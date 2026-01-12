<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

// Get the API keys from environment variables or config
$apiKey = getenv('OPENROUTER_API_KEY') ?: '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';
$serperApiKey = getenv('SERPER_API_KEY') ?: 'bc83a01536e2c5aa05222cb6607105bdb5e6a32c';

// Get the JSON data from the request
$input = json_decode(file_get_contents('php://input'), true);

// Check if we have image data or URL
if (!$input || (!isset($input['image_url']) && !isset($input['image_data']))) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing image data or URL']);
    exit;
}

try {
    if (isset($input['image_data'])) {
        // Handle base64 image data
        $imageData = $input['image_data'];
        
        // If it's a data URL, extract the base64 part
        if (strpos($imageData, 'data:image/') === 0) {
            $imageData = substr($imageData, strpos($imageData, ',') + 1);
        }
        
        // Create a data URL for the API
        $imageUrl = 'data:image/jpeg;base64,' . $imageData;
    } else {
        // Handle image URL
        $imageUrl = $input['image_url'];
        
        // Validate the image URL
        if (!filter_var($imageUrl, FILTER_VALIDATE_URL)) {
            http_response_code(400);
            echo json_encode(['error' => 'Invalid image URL format']);
            exit;
        }
    }
    
    // Log the image URL for debugging
    error_log("Analyzing image: " . (isset($input['image_data']) ? 'Base64 data' : $imageUrl));
    
    // STEP 1: Dish Detection Only (using OpenRouter AI)
    $dishDetectionResult = detectDishOrIngredients($imageUrl, $apiKey);
    
    // Handle special responses gracefully
    if (empty($dishDetectionResult) || $dishDetectionResult === 'Unknown dish') {
        echo json_encode([
            'success' => true,
            'result' => 'We could not identify a specific dish in the image. Please try another image or provide more context.',
            'dish_name' => 'Unknown'
        ]);
        exit;
    }
    
    if ($dishDetectionResult === 'Image shows ingredients, not a prepared dish.') {
        // STEP 1b: If ingredients detected, get specific ingredients and suggest dishes
        $ingredients = detectSpecificIngredients($imageUrl, $apiKey);
        $dishSuggestions = suggestDishesFromIngredients($ingredients, $apiKey);
        
        echo json_encode([
            'success' => true,
            'result' => "The image shows ingredients rather than a prepared dish.\n\nBased on the visible ingredients ($ingredients), here are possible dishes:\n\n" . $dishSuggestions,
            'dish_name' => 'Raw Ingredients'
        ]);
        exit;
    }
    
    // If we have a dish name, proceed with normal processing
    $dishName = $dishDetectionResult;
    
    // STEP 2: Perform Google Serper API search for comprehensive information
    $webData = performSerperSearch($dishName, $serperApiKey);

    // If no results from Serper, fall back to original search methods
    if (empty($webData)) {
        // STEP 2a: Free DuckDuckGo HTML Search (PHP)
        $searchResults = performDuckDuckGoSearch($dishName);

        // STEP 2b: Perform Wikipedia API search for more authoritative information
        $wikipediaResults = performWikipediaSearch($dishName);

        // STEP 3: Extract result links
        $links = extractResultLinks($searchResults);

        // STEP 3b: Add Wikipedia links if available
        if ($wikipediaResults) {
            if (is_array($wikipediaResults) && isset($wikipediaResults['url'])) {
                // Single result
                $links[] = $wikipediaResults['url'];
            } elseif (is_array($wikipediaResults)) {
                // Multiple results
                foreach ($wikipediaResults as $wikiResult) {
                    if (isset($wikiResult['url'])) {
                        $links[] = $wikiResult['url'];
                    }
                }
            }
        }

        // STEP 4: Fetch recipe/wiki pages
        $webData = fetchWebPages($links);

        // STEP 4b: Add Wikipedia data directly if available
        if ($wikipediaResults) {
            if (is_array($wikipediaResults) && isset($wikipediaResults['url'])) {
                // Single result
                $webData[] = $wikipediaResults;
            } elseif (is_array($wikipediaResults)) {
                // Multiple results
                foreach ($wikipediaResults as $wikiResult) {
                    if (isset($wikiResult['url']) && isset($wikiResult['text'])) {
                        $webData[] = $wikiResult;
                    }
                }
            }
        }

        // STEP 4c: Validate information consensus across sources
        $webData = validateConsensus($webData);
    }

    // STEP 5: Feed web data to GPT-4o for processing
    $finalResult = processWebDataWithAI($dishName, $webData, $apiKey);
    
    echo json_encode([
        'success' => true,
        'result' => $finalResult,
        'dish_name' => $dishName
    ]);
    
} catch (Exception $e) {
    error_log("Error in hybrid_analyze_food.php: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}

/**
 * Step 1: Detect dish name or ingredients using OpenRouter AI
 */
function detectDishOrIngredients($imageUrl, $apiKey) {
    // Prepare the request to OpenRouter API for dish detection only
    $postData = [
        "model" => "google/gemma-3-12b-it:free",
        "max_tokens" => 1000,
        "messages" => [
            [
                "role" => "user",
                "content" => [
                    [
                        "type" => "text",
                        "text" => "Analyze the food image. If the image clearly shows a prepared dish that is ready to eat or serve, with priority given to Filipino dishes (such as adobo, sinigang, lechon, pancit, lumpia, etc.), identify the most likely dish name only. If the image shows raw ingredients, spices, cooking materials, or uncooked food items that would need to be prepared/cooked to make a dish, respond with exactly \"Image shows ingredients, not a prepared dish.\" If unsure, respond with exactly \"Unknown dish.\" Do not list ingredients or other details. Respond with a short plain text string only. Be particularly careful to distinguish between a finished dish ready to serve and ingredients that need cooking."
                    ],
                    [
                        "type" => "image_url",
                        "image_url" => [
                            "url" => $imageUrl
                        ]
                    ]
                ]
            ]
        ]
    ];
    
    // Make the request to OpenRouter API
    $ch = curl_init("https://openrouter.ai/api/v1/chat/completions");
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($postData));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "Authorization: Bearer $apiKey",
        "Content-Type: application/json",
        "HTTP-Referer: " . ($_SERVER['HTTP_HOST'] ?? 'localhost'),
        "X-Title: Food Photo Analyzer"
    ]);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);
    
    if ($curlError) {
        throw new Exception('Curl error in dish detection: ' . $curlError);
    }
    
    if ($httpCode !== 200) {
        $errorResponse = json_decode($response, true);
        $errorMessage = isset($errorResponse['error']['message']) ? $errorResponse['error']['message'] : $response;
        throw new Exception('OpenRouter API error in dish detection (HTTP ' . $httpCode . '): ' . $errorMessage);
    }
    
    $responseData = json_decode($response, true);
    
    if (json_last_error() !== JSON_ERROR_NONE) {
        throw new Exception('Failed to parse OpenRouter response as JSON: ' . json_last_error_msg());
    }
    
    // Extract the dish name from the response
    $dishName = '';
    if (isset($responseData['choices'][0]['message']['content'])) {
        $dishName = trim($responseData['choices'][0]['message']['content']);
    }
    
    return $dishName;
}

/**
 * Step 1b: Detect specific ingredients using OpenRouter AI
 */
function detectSpecificIngredients($imageUrl, $apiKey) {
    // Prepare the request to OpenRouter API for ingredient detection
    $postData = [
        "model" => "google/gemma-3-12b-it:free",
        "max_tokens" => 1000,
        "messages" => [
            [
                "role" => "user",
                "content" => [
                    [
                        "type" => "text",
                        "text" => "Analyze the food image. Since this image shows ingredients rather than a prepared dish, identify the specific ingredients visible in the image. For Filipino cuisine, look for common ingredients like soy sauce, vinegar, calamansi, fish sauce, garlic, onions, tomatoes, bagoong, patis, and regional spices. For other cuisines, identify their characteristic ingredients. List them concisely, separated by commas. Only include ingredients that are clearly visible in the image. Do not include ingredients that might be used in preparing the dishes but are not visible. Respond with only the ingredient list."
                    ],
                    [
                        "type" => "image_url",
                        "image_url" => [
                            "url" => $imageUrl
                        ]
                    ]
                ]
            ]
        ]
    ];
    
    // Make the request to OpenRouter API
    $ch = curl_init("https://openrouter.ai/api/v1/chat/completions");
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($postData));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "Authorization: Bearer $apiKey",
        "Content-Type: application/json",
        "HTTP-Referer: " . ($_SERVER['HTTP_HOST'] ?? 'localhost'),
        "X-Title: Food Photo Analyzer"
    ]);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);
    
    if ($curlError) {
        throw new Exception('Curl error in ingredient detection: ' . $curlError);
    }
    
    if ($httpCode !== 200) {
        $errorResponse = json_decode($response, true);
        $errorMessage = isset($errorResponse['error']['message']) ? $errorResponse['error']['message'] : $response;
        throw new Exception('OpenRouter API error in ingredient detection (HTTP ' . $httpCode . '): ' . $errorMessage);
    }
    
    $responseData = json_decode($response, true);
    
    if (json_last_error() !== JSON_ERROR_NONE) {
        throw new Exception('Failed to parse OpenRouter response as JSON: ' . json_last_error_msg());
    }
    
    // Extract the ingredients from the response
    $ingredients = '';
    if (isset($responseData['choices'][0]['message']['content'])) {
        $ingredients = trim($responseData['choices'][0]['message']['content']);
    }
    
    return $ingredients;
}

/**
 * Step 1c: Suggest dishes based on ingredients using OpenRouter AI
 */
function suggestDishesFromIngredients($ingredients, $apiKey) {
    global $serperApiKey;
    
    // First, perform research using Serper API to get better context
    $researchData = performSerperSearchForIngredients($ingredients, $serperApiKey);
    
    // Prepare the research context for the AI
    $researchContext = "";
    if (!empty($researchData)) {
        $researchContext = "\n\nResearch context from reputable sources:\n";
        foreach ($researchData as $index => $data) {
            $researchContext .= "Source " . ($index + 1) . " (" . $data['url'] . "): " . substr($data['text'], 0, 500) . "...\n";
        }
    }
    
    // Prepare the request to OpenRouter API for dish suggestions
    $postData = [
        "model" => "mistralai/devstral-2512:free",
        "max_tokens" => 1000,
        "messages" => [
            [
                "role" => "user",
                "content" => "Given the following list of ingredients detected from the image: $ingredients, suggest ONLY dishes that can be PRIMARILY made using these EXACT ingredients. For Filipino cuisine, common dishes include adobo, sinigang, kare-kare, menudo, afritada, tinola, bulalo, sisig, lumpia, and pancit. However, ONLY suggest a dish if the core ingredients are present. For example, if pancit noodles are not visible in the ingredients list, do NOT suggest pancit dishes. Similarly, if vegetables or specific items required for certain dishes are missing, do NOT suggest those dishes. \n\nDo not suggest dishes that require many additional ingredients not listed. ONLY suggest dishes that can be made with the actual ingredients shown. Provide a brief description of each dish in the format:\n\n- Dish Name: Brief description\n\nImportant guidelines:\n1. Keep each dish description concise (maximum 2 sentences)\n2. Focus on the most distinctive characteristics of each dish\n3. Do not provide extensive historical or cultural background\n4. Prioritize practical cooking information over detailed narratives\n5. ONLY suggest dishes that can be reasonably made with the EXACT ingredients listed, prioritizing Filipino dishes\n6. If no suitable dishes can be suggested (because required core ingredients are missing), respond with \"No common dishes found that can be made primarily with these ingredients.\"\n\nExamples of correct matching:\n- Chicken, soy sauce, vinegar, garlic, brown sugar = Chicken Adobo (CORRECT)\n- Chicken, soy sauce, vinegar, garlic = Chicken Adobo variation (ACCEPTABLE)\n- Chicken, garlic, brown sugar = Not enough for specific dish (TOO GENERAL)\n\nExamples of incorrect matching:\n- Suggesting pancit when noodles are not in the ingredients\n- Suggesting sinigang when no souring agent (tamarind, kamias, etc.) is present\n- Suggesting kare-kare when no peanut sauce or oxtail is present\n\n$researchContext"
            ]
        ]
    ];
    
    // Make the request to OpenRouter API
    $ch = curl_init("https://openrouter.ai/api/v1/chat/completions");
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($postData));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "Authorization: Bearer $apiKey",
        "Content-Type: application/json",
        "HTTP-Referer: " . ($_SERVER['HTTP_HOST'] ?? 'localhost'),
        "X-Title: Food Photo Analyzer"
    ]);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);
    
    if ($curlError) {
        throw new Exception('Curl error in dish suggestions: ' . $curlError);
    }
    
    if ($httpCode !== 200) {
        $errorResponse = json_decode($response, true);
        $errorMessage = isset($errorResponse['error']['message']) ? $errorResponse['error']['message'] : $response;
        throw new Exception('OpenRouter API error in dish suggestions (HTTP ' . $httpCode . '): ' . $errorMessage);
    }
    
    $responseData = json_decode($response, true);
    
    if (json_last_error() !== JSON_ERROR_NONE) {
        throw new Exception('Failed to parse OpenRouter response as JSON: ' . json_last_error_msg());
    }
    
    // Extract the dish suggestions from the response
    $dishSuggestions = '';
    if (isset($responseData['choices'][0]['message']['content'])) {
        $dishSuggestions = trim($responseData['choices'][0]['message']['content']);
    }
    
    return $dishSuggestions;
}

/**
 * Step 2: Perform DuckDuckGo HTML search
 */
function performDuckDuckGoSearch($dishName) {
    // Enhanced search with multiple query variations for better results
    $queries = [
        $dishName . " ingredients nutrition",
        $dishName . " recipe ingredients",
        $dishName . " cooking instructions",
        $dishName . " nutritional information"
    ];
    
    $allResults = [];
    
    foreach ($queries as $query) {
        $url = "https://duckduckgo.com/html/?q=" . urlencode($query);
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_USERAGENT, "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36");
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 45); // Increased timeout for better reliability
        
        $html = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);
        
        if ($curlError) {
            error_log('Curl error in DuckDuckGo search for query "' . $query . '": ' . $curlError);
            continue; // Continue with other queries even if one fails
        }
        
        if ($httpCode === 200 && !empty($html)) {
            $allResults[] = $html;
        } else {
            error_log('DuckDuckGo search failed with HTTP code ' . $httpCode . ' for query: ' . $query);
        }
        
        // Add a small delay to prevent rate limiting
        usleep(500000); // 0.5 second delay
    }
    
    // Combine all results
    return implode("\n<!-- SEARCH_SEPARATOR -->\n", $allResults);
}

/**
 * Step 2b: Perform Wikipedia API search for more authoritative information
 */
function performWikipediaSearch($dishName) {
    // Clean the dish name for Wikipedia search
    $cleanDishName = str_replace(' ', '_', ucwords(strtolower($dishName)));
    $searchUrl = "https://en.wikipedia.org/api/rest_v1/page/summary/" . urlencode($cleanDishName);
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $searchUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_USERAGENT, "IntelliCookSystem/1.0 (https://intelligentcookingsystem.example.com)");
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);
    
    if ($curlError) {
        error_log('Curl error in Wikipedia search: ' . $curlError);
        return null;
    }
    
    if ($httpCode === 200) {
        $data = json_decode($response, true);
        if (isset($data['extract'])) {
            return [
                'url' => "https://en.wikipedia.org/wiki/" . urlencode($cleanDishName),
                'text' => $data['extract']
            ];
        }
    }
    
    // If exact match fails, try search API
    $searchApiUrl = "https://en.wikipedia.org/w/api.php?action=query&format=json&list=search&srsearch=" . urlencode($dishName) . "&srlimit=3";
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $searchApiUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_USERAGENT, "IntelliCookSystem/1.0 (https://intelligentcookingsystem.example.com)");
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);
    
    if ($curlError) {
        error_log('Curl error in Wikipedia search API: ' . $curlError);
        return null;
    }
    
    if ($httpCode === 200) {
        $data = json_decode($response, true);
        if (isset($data['query']['search'])) {
            $results = [];
            foreach ($data['query']['search'] as $item) {
                $pageTitle = $item['title'];
                $pageUrl = "https://en.wikipedia.org/wiki/" . str_replace(' ', '_', $pageTitle);
                
                // Get page extract
                $summaryUrl = "https://en.wikipedia.org/api/rest_v1/page/summary/" . urlencode($pageTitle);
                $ch = curl_init();
                curl_setopt($ch, CURLOPT_URL, $summaryUrl);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_USERAGENT, "IntelliCookSystem/1.0 (https://intelligentcookingsystem.example.com)");
                curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
                curl_setopt($ch, CURLOPT_TIMEOUT, 20);
                
                $summaryResponse = curl_exec($ch);
                curl_close($ch);
                
                if ($summaryResponse) {
                    $summaryData = json_decode($summaryResponse, true);
                    if (isset($summaryData['extract'])) {
                        $results[] = [
                            'url' => $pageUrl,
                            'text' => $summaryData['extract']
                        ];
                    }
                }
            }
            return $results;
        }
    }
    
    return null;
}

/**
 * Step 3: Extract result links from DuckDuckGo HTML
 */
function extractResultLinks($html) {
    // Split combined results if they exist
    $htmlSections = explode("<!-- SEARCH_SEPARATOR -->", $html);
    
    $allLinks = [];
    
    foreach ($htmlSections as $section) {
        // Extract links using the original pattern
        preg_match_all('/<a rel="nofollow" class="result__a" href="(.*?)"/', $section, $matches);
        $links = $matches[1];
        
        // Add additional link extraction patterns for better coverage
        preg_match_all('/<a class="result__a" href="(.*?)"/', $section, $matches2);
        $links = array_merge($links, $matches2[1]);
        
        // Filter out any empty links and duplicates
        foreach ($links as $link) {
            if (!empty($link) && filter_var($link, FILTER_VALIDATE_URL)) {
                $allLinks[] = $link;
            }
        }
    }
    
    // Remove duplicate links
    $allLinks = array_unique($allLinks);
    
    // Get top 10 links instead of 5 for more comprehensive research
    $links = array_slice($allLinks, 0, 10);
    
    return array_values($links); // Re-index array
}

/**
 * Step 4: Fetch web pages and extract text
 */
function fetchWebPages($links) {
    $webData = [];
    
    foreach ($links as $link) {
        try {
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $link);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_USERAGENT, "IntelliCookSystem/1.0 (https://intelligentcookingsystem.example.com)");
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 30); // Increased timeout
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); // Skip SSL verification for simplicity
            curl_setopt($ch, CURLOPT_MAXREDIRS, 5); // Limit redirects
            
            $html = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            
            if ($httpCode === 200 && !empty($html)) {
                // Strip HTML tags to get raw text
                $text = strip_tags($html);
                
                // Remove excessive whitespace
                $text = preg_replace('/\s+/', ' ', $text);
                $text = trim($text);
                
                // Increase text length limit for more detailed information
                if (strlen($text) > 20000) { // Increased from 10000 to 20000
                    $text = substr($text, 0, 20000);
                }
                
                // Only add if we have substantial content
                if (strlen($text) > 500) {
                    $webData[] = [
                        'url' => $link,
                        'text' => $text
                    ];
                }
            }
        } catch (Exception $e) {
            // Continue with other links even if one fails
            error_log("Failed to fetch link $link: " . $e->getMessage());
        }
        
        // Add a small delay to prevent rate limiting
        usleep(200000); // 0.2 second delay
    }
    
    return $webData;
}

/**
 * Step 2c: Perform Google Serper API search
 */
function performSerperSearch($dishName, $apiKey) {
    // Prepare the request to Serper API
    $queries = [
        $dishName . " ingredients nutrition",
        $dishName . " recipe ingredients",
        $dishName . " cooking instructions",
        $dishName . " nutritional information"
    ];
    
    $allResults = [];
    
    foreach ($queries as $query) {
        $postData = json_encode([
            "q" => $query,
            "location" => "Philippines",
            "gl" => "ph",
            "hl" => "en"
        ]);
        
        $ch = curl_init("https://google.serper.dev/search");
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            "X-API-KEY: " . $apiKey,
            "Content-Type: application/json"
        ]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);
        
        if ($curlError) {
            error_log('Curl error in Serper search for query "' . $query . '": ' . $curlError);
            continue;
        }
        
        if ($httpCode === 200) {
            $responseData = json_decode($response, true);
            if (json_last_error() === JSON_ERROR_NONE && isset($responseData['organic'])) {
                foreach ($responseData['organic'] as $result) {
                    if (isset($result['link']) && isset($result['snippet'])) {
                        $allResults[] = [
                            'url' => $result['link'],
                            'text' => (isset($result['title']) ? $result['title'] . "\n" : '') . $result['snippet']
                        ];
                    }
                }
            }
        } else {
            error_log('Serper search failed with HTTP code ' . $httpCode . ' for query: ' . $query);
        }
        
        // Add a small delay to prevent rate limiting
        usleep(100000); // 0.1 second delay
    }
    
    return $allResults;
}

/**
 * Step 2d: Perform Google Serper API search for ingredients
 */
function performSerperSearchForIngredients($ingredients, $apiKey) {
    // Prepare search queries based on the ingredients
    $ingredientList = explode(',', $ingredients);
    $ingredientList = array_map('trim', $ingredientList);
    
    $queries = [];
    
    // Create queries for ingredient combinations
    $queries[] = implode(' ', $ingredientList) . " recipe";
    $queries[] = implode(' ', $ingredientList) . " Filipino dish";
    $queries[] = "cooking with " . implode(' ', $ingredientList);
    
    // Add individual ingredient queries for better coverage
    foreach ($ingredientList as $ingredient) {
        if (strlen($ingredient) > 2) { // Only search for meaningful ingredients
            $queries[] = $ingredient . " recipe Filipino";
            $queries[] = $ingredient . " cooking method";
        }
    }
    
    $allResults = [];
    
    foreach ($queries as $query) {
        $postData = json_encode([
            "q" => $query,
            "location" => "Philippines",
            "gl" => "ph",
            "hl" => "en"
        ]);
        
        $ch = curl_init("https://google.serper.dev/search");
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            "X-API-KEY: " . $apiKey,
            "Content-Type: application/json"
        ]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);
        
        if ($curlError) {
            error_log('Curl error in Serper search for query "' . $query . '": ' . $curlError);
            continue;
        }
        
        if ($httpCode === 200) {
            $responseData = json_decode($response, true);
            if (json_last_error() === JSON_ERROR_NONE && isset($responseData['organic'])) {
                foreach ($responseData['organic'] as $result) {
                    if (isset($result['link']) && isset($result['snippet'])) {
                        $allResults[] = [
                            'url' => $result['link'],
                            'text' => (isset($result['title']) ? $result['title'] . "\n" : '') . $result['snippet']
                        ];
                    }
                }
            }
        } else {
            error_log('Serper search failed with HTTP code ' . $httpCode . ' for query: ' . $query);
        }
        
        // Add a small delay to prevent rate limiting
        usleep(100000); // 0.1 second delay
    }
    
    return array_slice($allResults, 0, 10); // Return top 10 results
}

/**
 * Step 4c: Validate information consensus across sources
 */
function validateConsensus($webData) {
    if (count($webData) < 2) {
        return $webData; // Not enough sources to validate consensus
    }
    
    // Extract key information from each source
    $ingredientMentions = [];
    $dishNames = [];
    
    foreach ($webData as $data) {
        // Extract potential dish names (titles, h1 tags, etc.)
        $urlParts = parse_url($data['url']);
        if (isset($urlParts['host'])) {
            $domain = str_replace('www.', '', $urlParts['host']);
            // Look for dish names in the URL or title
            $pathParts = explode('/', trim($urlParts['path'], '/'));
            foreach ($pathParts as $part) {
                if (!empty($part) && strlen($part) > 3 && !is_numeric($part)) {
                    $dishName = str_replace(['_', '-'], ' ', $part);
                    $dishName = ucwords(str_replace('.html', '', $dishName));
                    if (!isset($dishNames[$dishName])) {
                        $dishNames[$dishName] = ['count' => 0, 'sources' => []];
                    }
                    $dishNames[$dishName]['count']++;
                    $dishNames[$dishName]['sources'][] = $domain;
                }
            }
        }
        
        // Extract ingredient mentions
        $text = strtolower($data['text']);
        // Common ingredient patterns (this is a simplified approach)
        $commonIngredients = [
            'salt', 'pepper', 'oil', 'water', 'sugar', 'flour', 'butter', 'garlic',
            'onion', 'tomato', 'cheese', 'milk', 'eggs', 'rice', 'pasta', 'chicken',
            'beef', 'pork', 'fish', 'vegetables', 'herbs', 'spices', 'vinegar', 'soy sauce'
        ];
        
        foreach ($commonIngredients as $ingredient) {
            if (strpos($text, $ingredient) !== false) {
                if (!isset($ingredientMentions[$ingredient])) {
                    $ingredientMentions[$ingredient] = ['count' => 0, 'sources' => []];
                }
                $ingredientMentions[$ingredient]['count']++;
                $ingredientMentions[$ingredient]['sources'][] = $data['url'];
            }
        }
    }
    
    // Calculate consensus percentages
    $totalSources = count($webData);
    $consensusThreshold = 0.6; // 60% consensus required
    
    // Filter ingredients that meet consensus threshold
    $validatedIngredients = [];
    foreach ($ingredientMentions as $ingredient => $data) {
        $percentage = $data['count'] / $totalSources;
        if ($percentage >= $consensusThreshold) {
            $validatedIngredients[$ingredient] = [
                'percentage' => round($percentage * 100, 2),
                'sources' => $data['sources']
            ];
        }
    }
    
    // Find the most commonly mentioned dish name
    $primaryDish = null;
    $highestCount = 0;
    foreach ($dishNames as $dishName => $data) {
        if ($data['count'] > $highestCount) {
            $highestCount = $data['count'];
            $primaryDish = $dishName;
        }
    }
    
    // Add consensus information to the web data for AI processing
    $consensusInfo = "CONSENSUS VALIDATION REPORT:\n";
    $consensusInfo .= "Primary Dish Name: " . ($primaryDish ?: "Not determined") . "\n";
    $consensusInfo .= "Validated Ingredients (appearing in " . ($consensusThreshold * 100) . "%+ of sources):\n";
    
    foreach ($validatedIngredients as $ingredient => $data) {
        $consensusInfo .= "- " . ucfirst($ingredient) . " (" . $data['percentage'] . "% consensus)\n";
    }
    
    // Add consensus information as a special source
    $webData[] = [
        'url' => 'internal://consensus-validation-report',
        'text' => $consensusInfo
    ];
    
    return $webData;
}

/**
 * Step 5: Process web data with AI to generate final result
 */
function processWebDataWithAI($dishName, $webData, $apiKey) {
    // Build the prompt with web data
    $prompt = "Dish: $dishName\n\nBelow are extracted texts from online sources about this dish:\n\n";
    
    foreach ($webData as $index => $data) {
        $prompt .= "SOURCE " . ($index + 1) . " (" . $data['url'] . "):\n" . $data['text'] . "\n\n";
    }
    
    $prompt .= "Tasks: 1. Synthesize and summarize the dish based on the provided sources. 2. Identify the country or region of origin for the dish and mention it in the DISH SUMMARY section. 3. Identify ONLY the ingredients that are visible in the image and part of the dish. For Filipino dishes, pay special attention to common ingredients like soy sauce, vinegar, calamansi, fish sauce, garlic, onions, tomatoes, and regional spices. For other cuisines, identify their characteristic ingredients. Do not include ingredients that might be used in variations of the dish but are not visible in this specific image. 4. Group ingredients by frequency: Core (>70%), Common (30-70%), Optional (<30%). 5. Summarize the cooking method in clear, step-by-step instructions with estimated timing where available. 6. Provide detailed nutritional information ONLY if explicitly mentioned in sources. If nutritional information is not available in the sources, estimate basic nutritional values (calories, protein, fat, carbohydrates) based on the identified ingredients. 7. Clearly state any uncertainties or conflicting information found. 8. Use ONLY the provided source texts; do NOT add any external or assumed information. 9. If data is missing, explicitly say so. 10. **CRITICAL:** Present the final output in a clean, structured PLAIN TEXT format. **DO NOT USE ANY MARKDOWN SYNTAX (no #, ##, *, **, ---).** Use clear line breaks and indentation for readability. 11. Keep all descriptions and explanations concise and to the point. Avoid overly detailed historical or cultural background information. 12. Each section should be informative but brief, focusing on practical information rather than extensive narratives. 13. Pay special attention to identifying the specific type of meat or main ingredient visible in the image, especially common proteins like pork, chicken, beef, fish, or seafood, while being flexible for international cuisines. Format the final result using these EXACT ALL-CAPS headings and structure: DISH SUMMARY: [Concise description of the dish - maximum 2 short sentences. Include the country or region of origin. Focus only on what the dish is and its most distinctive characteristic. Do not include extensive historical background.] INGREDIENTS: Core: - [List ONLY core ingredients visible in the image, with emphasis on Filipino staples like soy sauce, vinegar, calamansi, fish sauce, garlic, onions, tomatoes for Filipino dishes, or appropriate ingredients for other cuisines] Common: - [List ONLY common ingredients visible in the image] Optional: - [List ONLY optional ingredients visible in the image] COOKING METHOD: Preparation Time: [time or \"Not specified\"] Cooking Time: [time or \"Not specified\"] Total Time: [time or \"Not specified\"] Steps: 1. [Step 1 - concise instruction] 2. [Step 2 - concise instruction] [and so on, using only numbers for steps] ORIGIN AND TRADITIONAL COOKING STYLE: [Describe the traditional cooking style or technique used for this dish and its cultural/regional origin, with emphasis on Filipino cooking methods when applicable] NUTRITIONAL INFORMATION: [Provide nutritional information if explicitly mentioned in sources. If not available, estimate basic values (calories, protein, fat, carbohydrates) based on ingredients. If completely unavailable, state \"Nutritional information not available.\"] UNCERTAINTIES & SOURCE CONFLICTS: [Brief description of uncertainties or \"None identified\"]";

    // Prepare the request to OpenRouter API with Devstral model
    $postData = [
        "model" => "kwaipilot/kat-coder-pro:free",
        "max_tokens" => 1000,
        "messages" => [
            [
                "role" => "user",
                "content" => $prompt
            ]
        ]
    ];
    
    // Make the request to OpenRouter API
    $ch = curl_init("https://openrouter.ai/api/v1/chat/completions");
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($postData));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "Authorization: Bearer $apiKey",
        "Content-Type: application/json",
        "HTTP-Referer: " . ($_SERVER['HTTP_HOST'] ?? 'localhost'),
        "X-Title: Food Photo Analyzer"
    ]);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 60); // Increased timeout for longer processing
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);
    
    if ($curlError) {
        throw new Exception('Curl error in web data processing: ' . $curlError);
    }
    
    if ($httpCode !== 200) {
        $errorResponse = json_decode($response, true);
        $errorMessage = isset($errorResponse['error']['message']) ? $errorResponse['error']['message'] : $response;
        throw new Exception('OpenRouter API error in web data processing (HTTP ' . $httpCode . '): ' . $errorMessage);
    }
    
    $responseData = json_decode($response, true);
    
    if (json_last_error() !== JSON_ERROR_NONE) {
        throw new Exception('Failed to parse OpenRouter response as JSON: ' . json_last_error_msg());
    }
    
    // Extract the result text from the response
    $resultText = '';
    if (isset($responseData['choices'][0]['message']['content'])) {
        $resultText = $responseData['choices'][0]['message']['content'];
    } else {
        $resultText = 'No result text found in response: ' . json_encode($responseData);
    }
    
    // Format the final result with proper sections
    $formattedResult = "DETECTED DISH\n$dishName\n\n" . $resultText;
    
    return $formattedResult;
}
?>