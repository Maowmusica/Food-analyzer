// DOM Elements
const chatMessages = document.getElementById('chatMessages');
const actionButton = document.getElementById('actionButton');
const actionMenu = document.getElementById('actionMenu');
const uploadOption = document.getElementById('uploadOption');
const cameraOption = document.getElementById('cameraOption');
const pasteOption = document.getElementById('pasteOption');
const fileInput = document.getElementById('fileInput');
const cameraContainer = document.getElementById('cameraContainer');
const video = document.getElementById('video');
const cancelCapture = document.getElementById('cancelCapture');
const captureButton = document.getElementById('captureButton');
const urlContainer = document.getElementById('urlContainer');
const imageUrlInput = document.getElementById('imageUrlInput');
const cancelUrl = document.getElementById('cancelUrl');
const setUrlButton = document.getElementById('setUrlButton');

let currentImageUrl = '';
let currentImageData = '';
let stream = null;
let currentFacingMode = 'environment'; // Default to rear camera

// Pre-loader elements
const preLoaderScreen = document.getElementById('pre-loader-screen');
const progressBar = document.querySelector('.progress');
const percentageText = document.querySelector('.percentage');
const introVideo = document.getElementById('intro-video'); // Added video element

// Auth Modal Elements
const authModal = document.getElementById('authModal');
const loginBtn = document.getElementById('loginBtn');
const closeBtn = document.querySelector('.close');
const toggleSwitch = document.querySelector('.toggle'); // For the flip card toggle

// Global variable to store user ID when logged in
let userId = null;

// Notification System
class NotificationManager {
    constructor(containerId) {
        this.container = document.getElementById(containerId);
        if (!this.container) {
            console.error('Notification container not found');
            return;
        }
    }

    show(title, message, type = 'info', duration = 5000) {
        const notification = document.createElement('div');
        notification.className = `notification ${type}`;
        
        let iconClass = 'fa-info-circle';
        if (type === 'success') iconClass = 'fa-check-circle';
        if (type === 'error') iconClass = 'fa-exclamation-circle';
        
        notification.innerHTML = `
            <div class="notification-icon">
                <i class="fas ${iconClass}"></i>
            </div>
            <div class="notification-content">
                <div class="notification-title">${title}</div>
                <div class="notification-message">${message}</div>
            </div>
            <button class="notification-close">
                <i class="fas fa-times"></i>
            </button>
        `;
        
        this.container.appendChild(notification);
        
        // Trigger animation
        setTimeout(() => {
            notification.classList.add('show');
        }, 10);
        
        // Add close event
        const closeBtn = notification.querySelector('.notification-close');
        closeBtn.addEventListener('click', () => {
            this.hide(notification);
        });
        
        // Auto hide after duration
        if (duration > 0) {
            setTimeout(() => {
                this.hide(notification);
            }, duration);
        }
        
        return notification;
    }
    
    hide(notification) {
        notification.classList.remove('show');
        setTimeout(() => {
            if (notification.parentNode === this.container) {
                this.container.removeChild(notification);
            }
        }, 300);
    }
}

// Initialize notification manager
const notificationManager = new NotificationManager('notificationContainer');

// Check if user is already logged in
document.addEventListener('DOMContentLoaded', function() {
    // Initialize pre-loader
    initPreLoader();
    
    checkLoginStatus();
    
    // Close dropdown when clicking on any dropdown item
    document.querySelectorAll('#userDropdownContent a').forEach(item => {
        item.addEventListener('click', function() {
            document.getElementById('userMenu').classList.remove('active');
        });
    });

        // Add event listener for profile link
    document.getElementById('profileLink').addEventListener('click', function(e) {
        e.preventDefault();
        document.getElementById('userMenu').classList.remove('active');
        // Could add profile-specific functionality here if needed
        notificationManager.show('Coming Soon', 'Profile functionality will be available in a future update.', 'info');
    });
    
    // Add QR code button functionality
    const qrButton = document.querySelector('a[href="#"] .fa-qrcode');
    if (qrButton) {
        qrButton.closest('a').addEventListener('click', function(e) {
            e.preventDefault();
            document.getElementById('qrInfoModal').style.display = 'block';
        });
    }
    
    // Close QR info modal when close button is clicked
    const qrCloseBtn = document.querySelector('#qrInfoModal .close');
    if (qrCloseBtn) {
        qrCloseBtn.addEventListener('click', function() {
            document.getElementById('qrInfoModal').style.display = 'none';
        });
    }
    
    // Add fade-in class for initial elements
    document.querySelector('.chat-container').classList.add('fade-in');
    
    // Add event listeners for the new chat interface
    initChatInterface();
});

// Initialize the new chat interface
function initChatInterface() {
    // Action button toggle
    actionButton.addEventListener('click', function(e) {
        e.stopPropagation();
        actionMenu.classList.toggle('show');
    });
    
    // Close menu when clicking elsewhere
    document.addEventListener('click', function(e) {
        if (!actionButton.contains(e.target) && !actionMenu.contains(e.target)) {
            actionMenu.classList.remove('show');
        }
    });
    
    // Upload option
    uploadOption.addEventListener('click', function() {
        actionMenu.classList.remove('show');
        fileInput.click();
    });
    
    // Camera option
    cameraOption.addEventListener('click', function() {
        actionMenu.classList.remove('show');
        openCamera();
    });
    
    // Paste URL option
    pasteOption.addEventListener('click', function() {
        actionMenu.classList.remove('show');
        urlContainer.style.display = 'block';
    });
    
    // File input change
    fileInput.addEventListener('change', handleFileSelect);
    
    // Cancel camera capture
    cancelCapture.addEventListener('click', function() {
        closeCamera();
    });
    
    // Capture image from camera
    captureButton.addEventListener('click', captureImage);
    
    // Cancel URL input
    cancelUrl.addEventListener('click', function() {
        urlContainer.style.display = 'none';
        imageUrlInput.value = '';
    });
    
    // Set URL button
    setUrlButton.addEventListener('click', function() {
        const url = imageUrlInput.value.trim();
        if (!url) {
            notificationManager.show('URL Required', 'Please enter a valid image URL.', 'error');
            return;
        }
        
        try {
            new URL(url);
            setCurrentImage(url);
            urlContainer.style.display = 'none';
            imageUrlInput.value = '';
            notificationManager.show('Image Set', 'Image URL has been set. Click the + button to analyze.', 'success');
        } catch (e) {
            notificationManager.show('Invalid URL', 'Please enter a valid image URL.', 'error');
        }
    });
    
    // Allow Enter key to set URL
    imageUrlInput.addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
            setUrlButton.click();
        }
    });
}

// Open camera for photo capture with camera switching capability
async function openCamera() {
    try {
        // Check if we're on a mobile device
        const isMobile = /Android|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent);
        
        // Get available video devices
        const devices = await navigator.mediaDevices.enumerateDevices();
        const videoDevices = devices.filter(device => device.kind === 'videoinput');
        
        // If we have multiple cameras and we're on mobile, ensure the switch button exists
        if (videoDevices.length > 1 && isMobile) {
            // Check if switch button already exists
            let switchButton = document.getElementById('cameraSwitch');
            
            if (!switchButton) {
                // Create camera switch button
                switchButton = document.createElement('button');
                switchButton.className = 'camera-switch';
                switchButton.id = 'cameraSwitch';
                switchButton.innerHTML = '<i class="fas fa-sync"></i>';
                switchButton.title = 'Switch Camera';
                
                // Add the switch button to the camera preview container
                const previewContainer = document.querySelector('.camera-preview-container');
                if (previewContainer) {
                    previewContainer.appendChild(switchButton);
                    
                    // Add event listener for camera switching
                    switchButton.addEventListener('click', switchCamera);
                }
            } else {
                // Make sure the button is visible
                switchButton.style.display = 'block';
            }
        }
        
        // Request camera access
        const constraints = {
            video: {
                facingMode: currentFacingMode
            }
        };
        
        stream = await navigator.mediaDevices.getUserMedia(constraints);
        const videoElement = document.getElementById('video');
        videoElement.srcObject = stream;
        cameraContainer.style.display = 'block';
        videoElement.play();
    } catch (err) {
        console.error('Error accessing camera:', err);
        notificationManager.show('Camera Error', 'Could not access the camera. Please check permissions.', 'error');
    }
}

// Switch between front and rear camera
async function switchCamera() {
    if (!stream) return;
    
    // Stop current stream
    const tracks = stream.getTracks();
    tracks.forEach(track => track.stop());
    
    // Toggle facing mode
    currentFacingMode = currentFacingMode === 'environment' ? 'user' : 'environment';
    
    try {
        // Request new stream with updated facing mode
        const constraints = {
            video: {
                facingMode: currentFacingMode
            }
        };
        
        stream = await navigator.mediaDevices.getUserMedia(constraints);
        const videoElement = document.getElementById('video');
        videoElement.srcObject = stream;
        videoElement.play();
    } catch (err) {
        console.error('Error switching camera:', err);
        notificationManager.show('Camera Error', 'Could not switch camera.', 'error');
    }
}

// Close camera
function closeCamera() {
    if (stream) {
        const tracks = stream.getTracks();
        tracks.forEach(track => track.stop());
        stream = null;
    }
    cameraContainer.style.display = 'none';
    
    // Hide camera switch button but keep it in the DOM
    const switchButton = document.getElementById('cameraSwitch');
    if (switchButton) {
        switchButton.style.display = 'none';
    }
}

// Compress image to maximum dimension of 1024px
function compressImage(file) {
    return new Promise((resolve, reject) => {
        const reader = new FileReader();
        reader.onload = function(event) {
            const img = new Image();
            img.onload = function() {
                // Calculate new dimensions maintaining aspect ratio
                let { width, height } = img;
                const maxWidth = 1024;
                const maxHeight = 1024;
                
                if (width > height) {
                    if (width > maxWidth) {
                        height = (height * maxWidth) / width;
                        width = maxWidth;
                    }
                } else {
                    if (height > maxHeight) {
                        width = (width * maxHeight) / height;
                        height = maxHeight;
                    }
                }
                
                // Create canvas and draw compressed image
                const canvas = document.createElement('canvas');
                canvas.width = width;
                canvas.height = height;
                
                const ctx = canvas.getContext('2d');
                ctx.drawImage(img, 0, 0, width, height);
                
                // Convert to blob
                canvas.toBlob(resolve, 'image/jpeg', 0.8);
            };
            img.onerror = reject;
            img.src = event.target.result;
        };
        reader.onerror = reject;
        reader.readAsDataURL(file);
    });
}

// Capture image from camera
function captureImage() {
    const videoElement = document.getElementById('video');
    const canvas = document.createElement('canvas');
    canvas.width = videoElement.videoWidth;
    canvas.height = videoElement.videoHeight;
    const ctx = canvas.getContext('2d');
    ctx.drawImage(videoElement, 0, 0, canvas.width, canvas.height);
    
    canvas.toBlob(async (blob) => {
        // Compress the captured image
        const compressedBlob = await compressImage(new File([blob], 'captured-image.jpg', { type: 'image/jpeg' }));
        const file = new File([compressedBlob], 'captured-image.jpg', { type: 'image/jpeg' });
        await uploadFile(file);
        closeCamera();
    }, 'image/jpeg');
}

// Handle file selection
function handleFileSelect(e) {
    const files = e.target.files;
    if (files.length) {
        uploadFile(files[0]);
    }
}

// Upload file function with compression
async function uploadFile(file) {
    // Check if file is an image
    if (!file.type.match('image.*')) {
        notificationManager.show('Invalid File Type', 'Please select a valid image file (JPEG, PNG, GIF, etc.)', 'error');
        return;
    }
    
    // Show uploading state in chat
    const messageDiv = document.createElement('div');
    messageDiv.className = 'message user-message';
    messageDiv.innerHTML = `
        <div class="message-avatar">
            <i class="fas fa-user"></i>
        </div>
        <div class="message-content">
            <div style="display: flex; flex-direction: column; align-items: center; justify-content: center; height: 100%;">
                <div class="bouncing-loader">
                    <div class="circle"></div>
                    <div class="circle"></div>
                    <div class="circle"></div>
                    <div class="shadow"></div>
                    <div class="shadow"></div>
                    <div class="shadow"></div>
                </div>
                <p class="loading-text">Uploading image...</p>
            </div>
        </div>
    `;
    chatMessages.appendChild(messageDiv);
    chatMessages.scrollTop = chatMessages.scrollHeight;
    
    try {
        // Compress the image before uploading
        const compressedFile = await compressImage(file);
        
        // Create a preview of the image
        const reader = new FileReader();
        reader.onload = async function(e) {
            const imageData = e.target.result;
            
            // Upload the image to the server
            const result = await uploadImageToServer(imageData);
            
            if (result.success) {
                // Set the image URL as the current image
                currentImageUrl = result.url;
                currentImageData = imageData;
                
                // Update the message with the image preview
                messageDiv.innerHTML = `
                    <div class="message-avatar">
                        <i class="fas fa-user"></i>
                    </div>
                    <div class="message-content image-message">
                        <img src="${result.url}" alt="Uploaded image" />
                    </div>
                `;
                
                // Add analyze button
                addAnalyzeButton();
                
                // Show success notification
                notificationManager.show('Upload Complete', 'Your image has been successfully uploaded.', 'success');
            } else {
                // Show error
                messageDiv.innerHTML = `
                    <div class="message-avatar">
                        <i class="fas fa-user"></i>
                    </div>
                    <div class="message-content">
                        <p>Error uploading image. Please try again.</p>
                    </div>
                `;
                notificationManager.show('Upload Error', result.error || 'Failed to upload image.', 'error');
            }
            
            chatMessages.scrollTop = chatMessages.scrollHeight;
        };
        reader.readAsDataURL(compressedFile);
    } catch (error) {
        console.error('Upload error:', error);
        notificationManager.show('Upload Error', 'Failed to upload image: ' + error.message, 'error');
    }
}

// Function to upload image to server
async function uploadImageToServer(imageData) {
    try {
        const response = await fetch('upload_image.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                image: imageData
            })
        });
        
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        
        const result = await response.json();
        return result;
    } catch (error) {
        console.error('Error uploading image:', error);
        throw error;
    }
}

// Set current image
function setCurrentImage(url) {
    currentImageUrl = url;
    currentImageData = '';
    
    // Add image message to chat
    const messageDiv = document.createElement('div');
    messageDiv.className = 'message user-message';
    messageDiv.innerHTML = `
        <div class="message-avatar">
            <i class="fas fa-user"></i>
        </div>
        <div class="message-content image-message">
            <img src="${url}" alt="Image from URL" />
        </div>
    `;
    chatMessages.appendChild(messageDiv);
    chatMessages.scrollTop = chatMessages.scrollHeight;
    
    // Add analyze button
    addAnalyzeButton();
}

// Add analyze button to chat
function addAnalyzeButton() {
    // Remove existing analyze button if present
    const existingButton = document.querySelector('.analyze-button');
    if (existingButton) {
        existingButton.remove();
    }
    
    // Create analyze button
    const analyzeButton = document.createElement('button');
    analyzeButton.className = 'analyze-button';
    analyzeButton.innerHTML = '<i class="fas fa-magic"></i> Analyze Food Image';
    analyzeButton.addEventListener('click', analyzeFoodImage);
    document.querySelector('.chat-container').appendChild(analyzeButton);
}

// Function to analyze the food image
async function analyzeFoodImage() {
    if (!currentImageUrl) {
        notificationManager.show('No Image Selected', 'Please upload or set an image before analyzing.', 'error');
        return;
    }
    
    // Remove analyze button
    const analyzeButton = document.querySelector('.analyze-button');
    if (analyzeButton) {
        analyzeButton.remove();
    }
    
    // Show analyzing state in chat
    const messageDiv = document.createElement('div');
    messageDiv.className = 'message ai-message';
    messageDiv.innerHTML = `
        <div class="message-avatar">
            <i class="fas fa-robot"></i>
        </div>
        <div class="message-content">
            <div style="display: flex; flex-direction: column; align-items: center; justify-content: center; height: 100%;">
                <div class="bouncing-loader">
                    <div class="circle"></div>
                    <div class="circle"></div>
                    <div class="circle"></div>
                    <div class="shadow"></div>
                    <div class="shadow"></div>
                    <div class="shadow"></div>
                </div>
                <p class="loading-text">Analyzing your food image...</p>
            </div>
        </div>
    `;
    chatMessages.appendChild(messageDiv);
    chatMessages.scrollTop = chatMessages.scrollHeight;
    
    try {
        // Check if this is a local image (from our uploads directory)
        const isLocalImage = currentImageUrl.includes('/uploads/');
        
        let requestData = {};
        
        if (isLocalImage && currentImageData) {
            // For local images, send the base64 data directly
            // Extract base64 part from data URL
            const base64Data = currentImageData.split(',')[1];
            requestData = {
                image_data: base64Data
            };
        } else {
            // For external images, just send the URL
            requestData = {
                image_url: currentImageUrl
            };
        }
        
        // Send request to analyze food using hybrid approach
        const response = await fetch('api/hybrid_analyze_food.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(requestData)
        });        
        
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        
        const result = await response.json();
        
        if (result.success) {
            // Format the result for better display
            const formattedResult = formatAiResponse(result.result);
            
            // Update the message with the analysis result
            messageDiv.innerHTML = `
                <div class="message-avatar">
                    <i class="fas fa-robot"></i>
                </div>
                <div class="message-content">
                    ${formattedResult}
                    <button class="save-result-button" onclick="saveAnalysisResult(this)">
                        <i class="fas fa-download"></i> Save Analysis Result
                    </button>
                </div>
            `;
        } else {
            throw new Error(result.error || 'Unknown error occurred');
        }
    } catch (error) {
        console.error('Analysis error:', error);
        messageDiv.innerHTML = `
            <div class="message-avatar">
                <i class="fas fa-robot"></i>
            </div>
            <div class="message-content">
                <p>Error analyzing image: ${error.message}</p>
            </div>
        `;
        notificationManager.show('Analysis Error', 'Failed to analyze image: ' + error.message, 'error');
    }
    
    chatMessages.scrollTop = chatMessages.scrollHeight;
}

// Function to format system response for better display
function formatAiResponse(responseText) {
    // Special handling for ingredient detection responses
    if (responseText.includes("The image shows ingredients rather than a prepared dish.")) {
        return formatIngredientResponse(responseText);
    }
    
    // Split the response into lines
    const lines = responseText.split('\n');
    let formattedHtml = '';
    let inDetectedDish = false;
    let inPossibleDishes = false;
    let inIngredients = false;
    let inInstructions = false;
    let inNutrition = false;
    let inOrigin = false;
    
    for (let line of lines) {
        line = line.trim();
        
        // Skip empty lines
        if (line === '') {
            formattedHtml += '<br>';
            continue;
        }
        
        // Check for section headers
        if (line.startsWith('DETECTED DISH')) {
            // Close any previous sections
            if (inPossibleDishes) formattedHtml += '</ul></div>';
            else if (inIngredients) formattedHtml += '</ul>';
            else if (inInstructions) formattedHtml += '</ol>';
            else if (inNutrition) formattedHtml += '</ul>';
            else if (inOrigin) formattedHtml += '</div>';
            
            inDetectedDish = true;
            inPossibleDishes = false;
            inIngredients = false;
            inInstructions = false;
            inNutrition = false;
            inOrigin = false;
            formattedHtml += `<div class="detected-dish"><h2>${line}</h2>`;
            continue;
        } else if (line.startsWith('POSSIBLE DISHES')) {
            // Close any previous sections
            if (inDetectedDish) formattedHtml += '</div>';
            else if (inIngredients) formattedHtml += '</ul>';
            else if (inInstructions) formattedHtml += '</ol>';
            else if (inNutrition) formattedHtml += '</ul>';
            else if (inOrigin) formattedHtml += '</div>';
            
            inPossibleDishes = true;
            inDetectedDish = false;
            inIngredients = false;
            inInstructions = false;
            inNutrition = false;
            inOrigin = false;
            formattedHtml += `<div class="possible-dishes"><h2>${line}</h2><ul>`;
            continue;
        } else if (line.startsWith('INGREDIENTS')) {
            // Close any previous sections
            if (inPossibleDishes) formattedHtml += '</ul></div>';
            else if (inInstructions) formattedHtml += '</ol>';
            else if (inNutrition) formattedHtml += '</ul>';
            else if (inOrigin) formattedHtml += '</div>';
            
            inIngredients = true;
            inPossibleDishes = false;
            inDetectedDish = false;
            inInstructions = false;
            inNutrition = false;
            inOrigin = false;
            formattedHtml += '<h3>Ingredients</h3><ul>';
            continue;
        } else if (line.startsWith('COOKING INSTRUCTIONS')) {
            // Close any previous sections
            if (inDetectedDish && !inIngredients && !inInstructions && !inNutrition && !inPossibleDishes && !inOrigin) {
                // Just a detected dish header, close it
                formattedHtml += '</div>';
                inDetectedDish = false;
            } else if (inPossibleDishes) formattedHtml += '</ul></div>';
            else if (inIngredients) formattedHtml += '</ul>';
            else if (inNutrition) formattedHtml += '</ul>';
            else if (inOrigin) formattedHtml += '</div>';
            
            inIngredients = false;
            inInstructions = true;
            inPossibleDishes = false;
            inDetectedDish = false;
            inNutrition = false;
            inOrigin = false;
            formattedHtml += '<h3>Cooking Instructions</h3><ol>';
            continue;
        } else if (line.startsWith('ORIGIN AND TRADITIONAL COOKING STYLE')) {
            // Close any previous sections
            if (inDetectedDish && !inIngredients && !inInstructions && !inNutrition && !inPossibleDishes && !inOrigin) {
                // Just a detected dish header, close it
                formattedHtml += '</div>';
                inDetectedDish = false;
            } else if (inPossibleDishes) formattedHtml += '</ul></div>';
            else if (inIngredients) formattedHtml += '</ul>';
            else if (inInstructions) formattedHtml += '</ol>';
            else if (inNutrition) formattedHtml += '</ul>';
            
            inOrigin = true;
            inIngredients = false;
            inInstructions = false;
            inPossibleDishes = false;
            inDetectedDish = false;
            inNutrition = false;
            formattedHtml += '<div class="origin-cooking"><h3>Origin and Traditional Cooking Style</h3>';
            continue;
        } else if (line.startsWith('NUTRITIONAL INFORMATION')) {
            // Close any previous sections
            if (inDetectedDish && !inIngredients && !inInstructions && !inNutrition && !inPossibleDishes && !inOrigin) {
                // Just a detected dish header, close it
                formattedHtml += '</div>';
                inDetectedDish = false;
            } else if (inPossibleDishes) formattedHtml += '</ul></div>';
            else if (inIngredients) formattedHtml += '</ul>';
            else if (inInstructions) formattedHtml += '</ol>';
            else if (inOrigin) formattedHtml += '</div>';
            
            inInstructions = false;
            inNutrition = true;
            inIngredients = false;
            inPossibleDishes = false;
            inDetectedDish = false;
            inOrigin = false;
            formattedHtml += '<h3>Nutritional Information</h3><ul class="nutritional-information">';
            continue;
        }
        
        // Handle list items
        if (line.startsWith('- ') || line.startsWith('▢ ')) {
            const item = line.substring(2).trim();
            if (inPossibleDishes) {
                formattedHtml += `<li>${item}</li>`;
            } else if (inIngredients || inNutrition) {
                formattedHtml += `<li>${item}</li>`;
            } else {
                formattedHtml += `<p>• ${item}</p>`;
            }
            continue;
        }
        
        // Handle numbered steps
        if (/^\d+\./.test(line)) {
            const step = line.substring(line.indexOf('.') + 1).trim();
            if (inInstructions) {
                formattedHtml += `<li>${step}</li>`;
            } else {
                formattedHtml += `<p>${line}</p>`;
            }
            continue;
        }
        
        // Handle name line in detected dish (more flexible matching)
        if (line.startsWith('Name:') || (inDetectedDish && !line.includes(':') && line.length > 0 && line !== 'DETECTED DISH')) {
            // If we're in detected dish and the line looks like a dish name (not a section header)
            if (inDetectedDish && !line.includes(':') && line.length > 0) {
                formattedHtml += `<h3>${line}</h3>`;
                continue;
            } else if (line.startsWith('Name:')) {
                const dishName = line.substring(5).trim();
                formattedHtml += `<h3>${dishName}</h3>`;
                continue;
            }
        }
        
        // Handle regular paragraphs
        if (line.length > 0) {
            if (inOrigin) {
                formattedHtml += `<p>${line}</p>`;
            } else {
                formattedHtml += `<p>${line}</p>`;
            }
        }
    }
    
    // Close any open tags at the end
    if (inDetectedDish) {
        formattedHtml += '</div>';
    } else if (inPossibleDishes) {
        formattedHtml += '</ul></div>';
    } else if (inIngredients) {
        formattedHtml += '</ul>';
    } else if (inInstructions) {
        formattedHtml += '</ol>';
    } else if (inNutrition) {
        formattedHtml += '</ul>';
    } else if (inOrigin) {
        formattedHtml += '</div>';
    }
    
    return formattedHtml;
}

// New function to format ingredient detection responses
function formatIngredientResponse(responseText) {
    // Parse the response based on the actual format from backend
    // Format: "The image shows ingredients rather than a prepared dish.\n\nBased on the visible ingredients (INGREDIENTS), here are possible dishes:\n\nDISH_SUGGESTIONS"
    
    let formattedHtml = '<div class="possible-dishes">';
    formattedHtml += '<h2>FOODLENS REPORT</h2>';
    formattedHtml += '<h3>Ingredient Analysis</h3>';
    
    // Add the introductory text
    formattedHtml += '<p>The image shows ingredients rather than a prepared dish.</p>';
    
    // Extract ingredients and dish suggestions using a more robust approach
    const introStart = responseText.indexOf("Based on the visible ingredients (");
    if (introStart !== -1) {
        const ingredientsStart = introStart + "Based on the visible ingredients (".length;
        const ingredientsEnd = responseText.indexOf(")", ingredientsStart);
        
        if (ingredientsEnd !== -1) {
            // Extract ingredients
            const ingredients = responseText.substring(ingredientsStart, ingredientsEnd);
            
            formattedHtml += '<h3>Detected Ingredients</h3>';
            formattedHtml += '<ul>';
            
            // Split ingredients by comma and clean them
            const ingredientsArray = ingredients.split(',').map(item => item.trim());
            ingredientsArray.forEach(ingredient => {
                if (ingredient) {
                    formattedHtml += `<li>${ingredient}</li>`;
                }
            });
            
            formattedHtml += '</ul>';
            
            // Extract dish suggestions
            const dishesMarker = "), here are possible dishes:";
            const dishesStart = responseText.indexOf(dishesMarker);
            
            if (dishesStart !== -1) {
                // Find the actual start of the dishes (after the marker and newlines)
                const dishesActualStart = dishesStart + dishesMarker.length + 2; // +2 for \n\n
                
                // Handle case where there might not be any dish suggestions
                if (dishesActualStart <= responseText.length) {
                    const dishesText = responseText.substring(dishesActualStart).trim();
                    
                    // Even if dishesText is empty, we still want to show the section header
                    formattedHtml += '<h3>Possible Dishes to Cook</h3>';
                    formattedHtml += '<ul>';
                    
                    if (dishesText) {
                        // Split dishes by lines and clean them
                        const dishes = dishesText.split('\n');
                        dishes.forEach(item => {
                            const cleanItem = item.trim().replace(/^[\*\-\d\.\s]+/, '');
                            if (cleanItem && cleanItem.length > 1) {
                                formattedHtml += `<li>${cleanItem}</li>`;
                            }
                        });
                    } else {
                        formattedHtml += '<li>No specific dish suggestions available at this time.</li>';
                    }
                    
                    formattedHtml += '</ul>';
                } else {
                    // Fallback: show section with a note that no dishes were found
                    formattedHtml += '<h3>Possible Dishes to Cook</h3>';
                    formattedHtml += '<ul>';
                    formattedHtml += '<li>Dish suggestions could not be generated. Try analyzing a different image.</li>';
                    formattedHtml += '</ul>';
                }
            } else {
                // Fallback: show section with a note that no dishes were found
                formattedHtml += '<h3>Possible Dishes to Cook</h3>';
                formattedHtml += '<ul>';
                formattedHtml += '<li>Dish suggestions could not be generated. Try analyzing a different image.</li>';
                formattedHtml += '</ul>';
            }
        }
    } else {
        // Fallback for unexpected format
        formattedHtml += '<h3>Detected Ingredients</h3>';
        formattedHtml += '<ul><li>Could not parse ingredients from response</li></ul>';
        formattedHtml += '<h3>Possible Dishes to Cook</h3>';
        formattedHtml += '<ul><li>Could not generate dish suggestions</li></ul>';
    }
    
    formattedHtml += '</div>';
    return formattedHtml;
}

// Close dropdown when pressing Escape key
document.addEventListener('keydown', function(event) {
    if (event.key === 'Escape' && userMenu.classList.contains('active')) {
        userMenu.classList.remove('active');
    }
});

// Open modal when login button is clicked
loginBtn.addEventListener('click', function(e) {
    e.preventDefault();
    authModal.style.display = 'block';
});

// Open QR info modal when QR code button is clicked
const qrButton = document.querySelector('a[href="#"] .fa-qrcode');
if (qrButton) {
    qrButton.closest('a').addEventListener('click', function(e) {
        e.preventDefault();
        document.getElementById('qrInfoModal').style.display = 'block';
    });
}

// Close QR info modal when close button is clicked
const qrCloseBtn = document.querySelector('#qrInfoModal .close');
if (qrCloseBtn) {
    qrCloseBtn.addEventListener('click', function() {
        document.getElementById('qrInfoModal').style.display = 'none';
    });
}

// Close modal when close button is clicked
closeBtn.addEventListener('click', function() {
    authModal.style.display = 'none';
});

// Close modal when clicking outside of modal content
window.addEventListener('click', function(event) {
    // Close dropdown when clicking outside
    if (userMenu.classList.contains('active') && 
        !userMenu.contains(event.target) && 
        event.target !== userDropdown) {
        userMenu.classList.remove('active');
    }
    
    // Also close modal when clicking outside of modal content
    if (event.target === authModal) {
        authModal.style.display = 'none';
    }
    
    // Close QR info modal when clicking outside of modal content
    const qrModal = document.getElementById('qrInfoModal');
    if (qrModal && event.target === qrModal) {
        qrModal.style.display = 'none';
    }
});

// Toggle dropdown when user clicks on profile button
const userDropdown = document.getElementById('userDropdown');
if (userDropdown) {
    userDropdown.addEventListener('click', function(e) {
        e.preventDefault();
        e.stopPropagation(); // Prevent event bubbling
        document.getElementById('userMenu').classList.toggle('active');
        
        // Ensure only one dropdown is open at a time
        if (document.getElementById('userMenu').classList.contains('active')) {
            // Close other dropdowns if any
        }
    });
}

// Handle login form submission
document.querySelector('.flip-card__front .flip-card__form').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    const email = formData.get('email');
    const password = formData.get('password');
    
    try {
        const response = await fetch('api/login.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                username: email, // Using email as username
                password: password
            })
        });
        
        // Check if the response is ok (status in the range 200-299)
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        
        const data = await response.json();
        
        if (data.success) {
            // Hide modal and update auth UI
            authModal.style.display = 'none';
            setAuthUI(true, data.user.username);
            userId = data.user.id;
            
            // Show success message
            notificationManager.show('Welcome Back!', 'You have been successfully logged in.', 'success');
            
            // Load user history
            loadUserHistory();
        } else {
            notificationManager.show('Login Failed', data.message || 'Unable to log in. Please check your credentials and try again.', 'error');
        }
    } catch (error) {
        console.error('Login error:', error);
        // Differentiate between network errors and HTTP errors
        if (error.name === 'TypeError') {
            notificationManager.show('Connection Error', 'Unable to connect to the server. Please check your connection and try again.', 'error');
        }
    }
});

// Handle register form submission
document.querySelector('.flip-card__back .flip-card__form').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    const name = formData.get('name');
    const email = formData.get('email');
    const password = formData.get('password');
    
    try {
        const response = await fetch('api/register.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                username: name,
                email: email,
                password: password
            })
        });
        
        const data = await response.json();
        
        if (data.success) {
            // Hide modal and update auth UI
            authModal.style.display = 'none';
            setAuthUI(true, data.user.username);
            userId = data.user.id;
            
            // Show success message
            notificationManager.show('Registration Complete!', 'Welcome to IntelliCook System, ' + data.user.username + '! Your account has been created successfully.', 'success');
            
        } else {
            notificationManager.show('Registration Failed', data.message || 'Unable to create account. Please check your information and try again.', 'error');
        }
    } catch (error) {
        console.error('Registration error:', error);
        notificationManager.show('Registration Failed', 'Unable to create account. Please try again.', 'error');
    }
});

// Logout functionality
document.getElementById('logoutLink').addEventListener('click', function(e) {
    e.preventDefault();
    
    fetch('api/logout.php')
        .then(response => {
            // Update auth UI to logged out state regardless of response
            setAuthUI(false);
            
            // Reset user ID
            userId = null;
            
            // Show success message
            notificationManager.show('Logged Out', 'You have been successfully logged out. Thank you for using IntelliCook System!', 'success');
            
            // Hide history section
            document.getElementById('history-section').style.display = 'none';
        })
        .catch(error => {
            console.error('Logout error:', error);
            // Still log out the user locally even if server request fails
            setAuthUI(false);
            userId = null;
            document.getElementById('history-section').style.display = 'none';
            notificationManager.show('Connection Error', 'Unable to connect to the server, but you have been logged out locally.', 'error');
        });
});

// Helper function to set authentication UI state
function setAuthUI(isLoggedIn, username = '') {
    const loginBtn = document.getElementById('loginBtn');
    const userMenu = document.getElementById('userMenu');
    const usernameDisplay = document.getElementById('usernameDisplay');
    
    if (isLoggedIn) {
        // User is logged in - show user menu, hide login button
        loginBtn.style.display = 'none';
        userMenu.style.display = 'block';
        usernameDisplay.textContent = username;
    } else {
        // User is not logged in - show login button, hide user menu
        loginBtn.style.display = 'block';
        userMenu.style.display = 'none';
        usernameDisplay.textContent = '';
    }
}

// Check login status on page load
async function checkLoginStatus() {
    try {
        const response = await fetch('api/check_session.php');
        const data = await response.json();
        
        if (data.logged_in) {
            // User is logged in
            setAuthUI(true, data.user.username);
            userId = data.user.id;
            
        } else {
            // User is not logged in
            setAuthUI(false);
            userId = null;
        }
    } catch (error) {
        console.error('Session check error:', error);
        // In case of error, default to logged out state
        setAuthUI(false);
        userId = null;
    }
}

// FAQ Accordion
document.querySelectorAll('.faq-question').forEach(question => {
    question.addEventListener('click', () => {
        const faqItem = question.parentElement;
        faqItem.classList.toggle('active');
    });
});

// Smooth scrolling for anchor links
document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function(e) {
        e.preventDefault();
        
        const target = document.querySelector(this.getAttribute('href'));
        if (target) {
            window.scrollTo({
                top: target.offsetTop - 80,
                behavior: 'smooth'
            });
        }
    });
});

// Add fade-in animation to sections when they come into view
const observerOptions = {
    root: null,
    rootMargin: '0px',
    threshold: 0.1
};

const observer = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
        if (entry.isIntersecting) {
            entry.target.classList.add('fade-in');
        }
    });
}, observerOptions);

// Observe all sections
document.querySelectorAll('.section').forEach(section => {
    section.style.opacity = '0';
    section.style.transform = 'translateY(20px)';
    section.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
    
    observer.observe(section);
});

// No CTA buttons in intro sections - user scrolls naturally to analyzer

// Function to initialize and control the pre-loader
function initPreLoader() {
    if (!preLoaderScreen) return;
    
    const progressText = document.querySelector('.progress-text');
    let progress = 0;
    
    // Update progress every 60ms to reach 100% in 6 seconds
    const interval = setInterval(() => {
        progress += 1;
        if (progressText) {
            progressText.textContent = `${progress}%`;
        }
        
        if (progress >= 100) {
            clearInterval(interval);
            // Play video when progress reaches 100%
            setTimeout(() => {
                playIntroVideo();
            }, 100); // Small delay to show 100%
        }
    }, 60); // 60ms * 100 = 6000ms (6 seconds)
}

// Function to play the intro video
function playIntroVideo() {
    if (introVideo && preLoaderScreen) {
        // Hide the loader container and show the video
        const loaderContainer = document.querySelector('.loader-container');
        if (loaderContainer) {
            loaderContainer.style.display = 'none';
        }
        
        // Add class to show video
        introVideo.classList.add('video-playing');
        
        // Improve video compatibility for all devices
        introVideo.setAttribute('playsinline', '');
        introVideo.setAttribute('webkit-playsinline', '');
        introVideo.setAttribute('preload', 'auto');
        introVideo.muted = true;
        
        // Check if video can play
        const canPlayMp4 = introVideo.canPlayType('video/mp4');
        const canPlayWebm = introVideo.canPlayType('video/webm');
        const canPlayOgg = introVideo.canPlayType('video/ogg');
        
        console.log('Video support - MP4:', canPlayMp4, 'WebM:', canPlayWebm, 'OGG:', canPlayOgg);
        
        // Play the video
        const playPromise = introVideo.play();
        
        if (playPromise !== undefined) {
            playPromise.then(() => {
                // Video is playing successfully
                console.log('Video is playing');
            }).catch(error => {
                // Auto-play was prevented
                console.log('Auto-play was prevented:', error);
                // Try to unmute and play again (for some mobile browsers)
                introVideo.muted = false;
                const retryPlayPromise = introVideo.play();
                if (retryPlayPromise !== undefined) {
                    retryPlayPromise.catch(retryError => {
                        console.log('Retry play failed:', retryError);
                        // Hide the pre-loader after a delay even if video fails
                        hidePreLoader();
                    });
                }
            });
        }
        
        // Hide the pre-loader when video ends
        introVideo.addEventListener('ended', function() {
            hidePreLoader();
        });
        
        // Handle video errors
        introVideo.addEventListener('error', function(e) {
            console.log('Video error occurred:', e);
            // Hide the pre-loader if video fails
            hidePreLoader();
        });
        
        // Fallback: hide the pre-loader after 10 seconds in case of issues
        setTimeout(() => {
            hidePreLoader();
        }, 10000);
    } else {
        // If no video, hide the pre-loader normally
        hidePreLoader();
    }
}

// Function to hide the pre-loader
function hidePreLoader() {
    if (preLoaderScreen) {
        preLoaderScreen.classList.add('hidden');
        
        // Add a small delay before completely removing to allow fade-out animation
        setTimeout(() => {
            if (preLoaderScreen) {
                preLoaderScreen.style.display = 'none';
            }
        }, 500);
    }
}

// Social Share Functionality
document.addEventListener('DOMContentLoaded', function() {
    // Get all share buttons
    const facebookShare = document.querySelector('.share-icons a[href="#"] .fa-facebook-f');
    const twitterShare = document.querySelector('.share-icons a[href="#"] .fa-twitter');
    const linkedinShare = document.querySelector('.share-icons a[href="#"] .fa-linkedin-in');
    
    // Facebook Share
    if (facebookShare) {
        facebookShare.closest('a').addEventListener('click', function(e) {
            e.preventDefault();
            const url = encodeURIComponent(window.location.href);
            const title = encodeURIComponent('Check out this amazing IntelliCook System tool!');
            window.open(`https://www.facebook.com/sharer/sharer.php?u=${url}&quote=${title}`, '_blank', 'width=600,height=400');
        });
    }
    
    // Twitter Share
    if (twitterShare) {
        twitterShare.closest('a').addEventListener('click', function(e) {
            e.preventDefault();
            const url = encodeURIComponent(window.location.href);
            const text = encodeURIComponent('Check out this amazing IntelliCook System tool! Analyze food images and get detailed nutritional information. #FoodTech #Nutrition');
            window.open(`https://twitter.com/intent/tweet?url=${url}&text=${text}`, '_blank', 'width=600,height=400');
        });
    }
    
    // LinkedIn Share
    if (linkedinShare) {
        linkedinShare.closest('a').addEventListener('click', function(e) {
            e.preventDefault();
            const url = encodeURIComponent(window.location.href);
            const title = encodeURIComponent('IntelliCook System - Advanced Food Image Analysis Tool');
            const summary = encodeURIComponent('Analyze food images and get detailed nutritional information with this innovative tool.');
            window.open(`https://www.linkedin.com/shareArticle?mini=true&url=${url}&title=${title}&summary=${summary}`, '_blank', 'width=600,height=400');
        });
    }
    
    // Note: Instagram doesn't allow direct sharing via web URLs
    // We'll show a notification for Instagram informing the user
    const instagramShare = document.querySelector('.share-icons a[href="#"] .fa-instagram');
    if (instagramShare) {
        instagramShare.closest('a').addEventListener('click', function(e) {
            e.preventDefault();
            notificationManager.show('Instagram Sharing', 'To share on Instagram, please take a screenshot of the tool and post it directly from the Instagram app.', 'info');
        });
    }
});

// Header hide/show on scroll functionality
let lastScrollTop = 0;
const navbar = document.querySelector('.navbar');
let isNavbarVisible = true;

window.addEventListener('scroll', function() {
    let scrollTop = window.pageYOffset || document.documentElement.scrollTop;
    
    // If scrolling down and navbar is visible
    if (scrollTop > lastScrollTop && isNavbarVisible) {
        // Hide navbar with smooth slide up and fade effect
        navbar.style.transform = 'translate(-50%, -100%)';
        navbar.style.opacity = '0';
        isNavbarVisible = false;
    } 
    // If scrolling up and navbar is not visible
    else if (scrollTop < lastScrollTop && !isNavbarVisible) {
        // Show navbar with smooth slide down and fade in effect
        navbar.style.transform = 'translate(-50%, 0)';
        navbar.style.opacity = '1';
        isNavbarVisible = true;
    }
    
    lastScrollTop = scrollTop;
});

// Function to save analysis result
function saveAnalysisResult(button) {
    // Find the message content container
    const messageContent = button.closest('.message-content');
    
    // Create a clone of the content to avoid modifying the original
    const contentClone = messageContent.cloneNode(true);
    
    // Remove the save button from the clone
    const saveButton = contentClone.querySelector('.save-result-button');
    if (saveButton) {
        saveButton.remove();
    }
    
    // Create a temporary container for the content
    const tempContainer = document.createElement('div');
    tempContainer.style.cssText = `
        padding: 30px;
        background: #1e1e1e;
        color: #ffffff;
        font-family: Arial, sans-serif;
        border-radius: 12px;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.5);
        max-width: 600px;
        margin: 0 auto;
        border: 1px solid rgba(255, 140, 0, 0.3);
    `;
    tempContainer.appendChild(contentClone);
    
    // Add a header to the image
    const header = document.createElement('div');
    header.style.cssText = `
        text-align: center;
        margin-bottom: 20px;
        padding-bottom: 15px;
        border-bottom: 2px solid #ff8c00;
    `;
    header.innerHTML = `
        <h1 style="color: #ff8c00; margin: 0; font-size: 1.8em;">IntelliCook Analysis Result</h1>
        <div style="color: #aaa; font-size: 0.9em; margin-top: 8px;">Generated on: ${new Date().toLocaleString()}</div>
    `;
    tempContainer.insertBefore(header, tempContainer.firstChild);
    
    // Add the temporary container to the document
    document.body.appendChild(tempContainer);
    
    // Use html2canvas to convert the content to an image
    html2canvas(tempContainer, {
        backgroundColor: '#1e1e1e',
        scale: 2, // Higher quality
        useCORS: true,
        allowTaint: true,
        width: tempContainer.scrollWidth,
        height: tempContainer.scrollHeight
    }).then(canvas => {
        // Create a download link
        const link = document.createElement('a');
        link.download = `intelligent-analysis-${new Date().getTime()}.png`;
        link.href = canvas.toDataURL('image/png');
        
        // Trigger download
        document.body.appendChild(link);
        link.click();
        
        // Clean up
        document.body.removeChild(link);
        document.body.removeChild(tempContainer);
        
        // Show feedback to user
        button.innerHTML = '<i class="fas fa-check"></i> Saved!';
        button.classList.add('copied');
        
        // Reset button after 2 seconds
        setTimeout(() => {
            button.innerHTML = '<i class="fas fa-download"></i> Save Analysis Result';
            button.classList.remove('copied');
        }, 2000);
    }).catch(error => {
        console.error('Error saving image:', error);
        // Fallback to a simpler approach if html2canvas fails
        document.body.removeChild(tempContainer);
        
        // Alternative approach: use canvas to create a simple image
        const canvas = document.createElement('canvas');
        const ctx = canvas.getContext('2d');
        canvas.width = 600;
        canvas.height = 400;
        
        // Fill background
        ctx.fillStyle = '#1e1e1e';
        ctx.fillRect(0, 0, canvas.width, canvas.height);
        
        // Add text
        ctx.fillStyle = '#ffffff';
        ctx.font = '16px Arial';
        ctx.textAlign = 'center';
        
        // Title
        ctx.fillStyle = '#ff8c00';
        ctx.font = 'bold 20px Arial';
        ctx.fillText('IntelliCook Analysis Result', canvas.width / 2, 50);
        
        // Date
        ctx.fillStyle = '#aaaaaa';
        ctx.font = '14px Arial';
        ctx.fillText(`Generated on: ${new Date().toLocaleString()}`, canvas.width / 2, 80);
        
        // Analysis text (simplified)
        ctx.fillStyle = '#ffffff';
        ctx.font = '14px Arial';
        const analysisText = messageContent.innerText || 'Analysis result';
        const lines = analysisText.split('\n').filter(line => line.trim() !== '');
        
        let y = 120;
        for (let i = 0; i < Math.min(lines.length, 15); i++) { // Limit to 15 lines
            const line = lines[i].substring(0, 50); // Limit line length
            if (line.length > 0) {
                ctx.fillText(line, canvas.width / 2, y);
                y += 25;
            }
        }
        
        // Create download link
        const link = document.createElement('a');
        link.download = `intelligent-analysis-${new Date().getTime()}.png`;
        link.href = canvas.toDataURL('image/png');
        
        // Trigger download
        document.body.appendChild(link);
        link.click();
        
        // Clean up
        document.body.removeChild(link);
        
        // Show feedback to user
        button.innerHTML = '<i class="fas fa-check"></i> Saved!';
        button.classList.add('copied');
        
        // Reset button after 2 seconds
        setTimeout(() => {
            button.innerHTML = '<i class="fas fa-download"></i> Save Analysis Result';
            button.classList.remove('copied');
        }, 2000);
    });
}

// Ensure the navbar is visible when the page loads
document.addEventListener('DOMContentLoaded', function() {
    navbar.style.transform = 'translate(-50%, 0)';
    navbar.style.opacity = '1';
    navbar.style.transition = 'transform 0.3s ease, opacity 0.3s ease';
});