# Ingredient-Based Dish Suggestions for FoodLens

## Overview

I've implemented an enhanced dish detection system that can now identify when an image shows raw ingredients rather than a prepared dish, and provide intelligent dish suggestions based on those ingredients.

## Key Improvements

### Two-Step Detection Process

The system now uses a two-step approach for better accuracy:

1. **Initial Detection**: Determines if the image shows a prepared dish or raw ingredients
2. **Specialized Processing**: If ingredients are detected, identifies specific ingredients and suggests possible dishes

### Enhanced Prompts

All prompts have been improved for better AI understanding and response quality:

1. **Dish/Ingredient Detection Prompt**:
   ```
   Analyze the food image. If the image clearly shows a prepared dish, identify the most likely dish name only. If the image shows only raw ingredients, spices, or cooking materials and not a prepared dish, respond with exactly "Image shows ingredients, not a prepared dish." If unsure, respond with exactly "Unknown dish." Do not list ingredients or other details. Respond with a short plain text string only.
   ```

2. **Ingredient Identification Prompt**:
   ```
   Analyze the food image. Since this image shows ingredients rather than a prepared dish, identify the specific ingredients visible in the image. List them concisely, separated by commas. Respond with only the ingredient list.
   ```

3. **Dish Suggestion Prompt**:
   ```
   Given the following list of ingredients detected from the image: [ingredients], suggest at least 3 possible dishes that can be prepared using these ingredients. Provide a brief description of each dish in the format:

   - Dish Name: Brief description
   ```

## Implementation Details

### New Functions

1. **`detectDishOrIngredients($imageUrl, $apiKey)`**:
   - Determines if image shows a prepared dish or raw ingredients
   - Returns dish name, "Image shows ingredients, not a prepared dish.", or "Unknown dish"

2. **`detectSpecificIngredients($imageUrl, $apiKey)`**:
   - When ingredients are detected, identifies specific ingredients in the image
   - Returns a comma-separated list of ingredients

3. **`suggestDishesFromIngredients($ingredients, $apiKey)`**:
   - Takes a list of ingredients and suggests possible dishes
   - Returns formatted dish suggestions with brief descriptions

### Response Handling

The system now handles three distinct cases:

1. **Prepared Dish Detected**:
   - Normal processing continues with web search and AI analysis
   - Returns detailed dish information

2. **Ingredients Detected**:
   - Triggers specialized ingredient processing
   - Returns ingredient list and dish suggestions
   - Provides user-friendly formatted response

3. **Unknown/Unclear Image**:
   - Returns helpful message to user
   - Maintains consistent JSON response format

## Benefits

1. **Improved Accuracy**: Better distinguishes between prepared dishes and raw ingredients
2. **Enhanced User Experience**: Provides valuable suggestions even when no prepared dish is detected
3. **Intelligent Processing**: Uses specialized prompts for different image types
4. **Consistent API**: All responses maintain the same JSON structure
5. **Graceful Handling**: No exceptions thrown for edge cases

## Response Formats

### Prepared Dish
```json
{
  "success": true,
  "result": "[Detailed dish analysis]",
  "dish_name": "Dish Name"
}
```

### Ingredients Detected
```json
{
  "success": true,
  "result": "The image shows ingredients rather than a prepared dish.\n\nBased on the visible ingredients ([ingredient list]), here are possible dishes:\n\n[Dish suggestions with descriptions]",
  "dish_name": "Raw Ingredients"
}
```

### Unknown Image
```json
{
  "success": true,
  "result": "We could not identify a specific dish in the image. Please try another image or provide more context.",
  "dish_name": "Unknown"
}
```

## Testing

You can test this functionality by:

1. Uploading images of prepared dishes (should work as before)
2. Uploading images of raw ingredients (should now show ingredient list and dish suggestions)
3. Uploading unclear images (should show helpful message)

## Integration

The implementation maintains full backward compatibility with the existing frontend code. No changes are needed to `script.js` or any other frontend files.