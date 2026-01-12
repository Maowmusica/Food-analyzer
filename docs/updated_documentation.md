# IntelliCook System - Documentation

## Table of Contents
1. [Overview](#overview)
2. [System Architecture](#system-architecture)
3. [Technology Stack](#technology-stack)
4. [Features](#features)
5. [Installation & Setup](#installation--setup)
6. [Database Schema](#database-schema)
7. [API Endpoints](#api-endpoints)
8. [Frontend Components](#frontend-components)
9. [Backend Implementation](#backend-implementation)
10. [Authentication System](#authentication-system)
11. [AI Integration](#ai-integration)
12. [Styling & UI](#styling--ui)
13. [Deployment](#deployment)

## Overview

IntelliCook System is an advanced food analysis platform that leverages AI vision technology to identify food items from images and provide detailed information including ingredients, cooking instructions, and nutritional data. The system presents itself as a proprietary technology platform without revealing its AI backend to maintain a professional perception.

## System Architecture

The IntelliCook System follows a client-server architecture with the following components:

```
┌─────────────────┐    ┌──────────────────┐    ┌──────────────────┐
│   Frontend      │    │   Backend/API    │    │   AI Services    │
│                 │    │                  │    │                  │
│  HTML/CSS/JS    │◄──►│   PHP Scripts    │◄──►│ OpenRouter API   │
│                 │    │                  │    │                  │
└─────────────────┘    └──────────────────┘    └──────────────────┘
                              │
                              ▼
                       ┌─────────────┐
                       │  Database   │
                       │   (MySQL)   │
                       └─────────────┘
                              │
                              ▼
                    ┌──────────────────┐
                    │ External APIs    │
                    │                  │
                    │ - Serper API     │
                    │ - Wikipedia API  │
                    │ - DuckDuckGo     │
                    └──────────────────┘
```

## Technology Stack

### Frontend
- HTML5
- CSS3 with custom styling
- JavaScript (Vanilla JS, no frameworks)
- Font Awesome 6.4.0 (CDN)

### Backend
- PHP 7.x+
- MySQL Database
- cURL for API requests

### External Services
- OpenRouter API gateway
- Serper API for web search
- Wikipedia API for authoritative information
- DuckDuckGo for additional search capabilities

## Features

### Core Features
1. **Food Image Analysis**
   - Upload food images via URL or file upload
   - Drag and drop image support
   - Paste image from clipboard
   - AI-powered food identification with focus on Filipino dishes

2. **Detailed Analysis Results**
   - Detected dish identification (with emphasis on Filipino cuisine)
   - Ingredient lists with measurements
   - Cooking instructions
   - Nutritional information (estimated)

3. **User Authentication System**
   - User registration and login
   - Session management
   - Profile management

4. **Responsive UI**
   - Dark theme design
   - Mobile-friendly responsive layout
   - Smooth animations and transitions
   - Chat-based interface

### UI Components
- Interactive upload interface with chat-based interaction
- Real-time notifications
- Floating AI assistant panel
- Social sharing options
- QR Code feature information

## Installation & Setup

### Prerequisites
- Web server with PHP 7.x+ support
- MySQL database
- Internet connectivity for AI API access

### Deployment Steps
1. Upload all files to your web server
2. Configure database settings in `db_config.php`
3. Run SQL commands in `database/setup_db.sql` to create database tables
4. Obtain API keys for OpenRouter and Serper services

### Database Configuration
Edit `db_config.php` with your database credentials:
```php
define('DB_HOST', 'your_database_host');
define('DB_PORT', your_database_port);
define('DB_USER', 'your_database_user');
define('DB_PASS', 'your_database_password');
define('DB_NAME', 'your_database_name');
```

## Database Schema

### Users Table
```sql
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
```

### Indexes for Performance
```sql
CREATE INDEX idx_users_username ON users(username);
CREATE INDEX idx_users_email ON users(email);
```

## API Endpoints

### Authentication
| Endpoint | Method | Description |
|----------|--------|-------------|
| `/api/login.php` | POST | User login |
| `/api/register.php` | POST | User registration |
| `/api/logout.php` | GET/POST | User logout |
| `/api/check_session.php` | GET | Check login status |

### Analysis
| Endpoint | Method | Description |
|----------|--------|-------------|
| `/api/hybrid_analyze_food.php` | POST | Enhanced food analysis with deep research capabilities |
| `/upload_image.php` | POST | Upload image file |
| `/api/profile.php` | GET | Get user profile |

### Example Requests

#### Login
```javascript
fetch('api/login.php', {
    method: 'POST',
    headers: {
        'Content-Type': 'application/json'
    },
    body: JSON.stringify({
        username: 'user@example.com',
        password: 'password123'
    })
})
```

#### Analyze Food Image
```javascript
fetch('api/hybrid_analyze_food.php', {
    method: 'POST',
    headers: {
        'Content-Type': 'application/json'
    },
    body: JSON.stringify({
        image_url: 'https://example.com/food-image.jpg'
    })
})
```

## Frontend Components

### Main Interface
The main interface uses a chat-based design with:
1. **Chat Container**: Conversation-style interaction with AI
2. **Input Area**: Action button (+) for uploading images

### Authentication Modal
- Login and registration tabs
- Form validation
- Real-time feedback

### Notification System
Custom notification manager with:
- Success, error, and info message types
- Auto-dismissal
- Manual dismissal

## Backend Implementation

### Core Files
- `index.php`: Main frontend interface
- `api/hybrid_analyze_food.php`: Enhanced AI analysis processor with deep research capabilities
- `upload_image.php`: Image upload handler
- `db_config.php`: Database configuration
- `database/setup_db.sql`: Database schema

### Authentication Files
- `api/login.php`: User login processing
- `api/register.php`: User registration
- `api/logout.php`: User logout
- `api/check_session.php`: Session validation
- `api/profile.php`: User profile

### Utility Files
- `css/style.css`: Styling
- `js/script.js`: Client-side functionality
- `js/config.js`: Configuration settings

## Authentication System

### Registration Process
1. User submits registration form
2. Server validates input data
3. Checks for existing username/email
4. Hashes password using PHP's `password_hash()`
5. Stores user in database
6. Creates user session

### Login Process
1. User submits login form
2. Server validates credentials
3. Verifies password using `password_verify()`
4. Creates user session on success
5. Returns user data to frontend

### Session Management
- Uses PHP sessions for state management
- Session data includes user ID, username, and email
- Automatic session validation on page load

## AI Integration

### OpenRouter API
The system uses OpenRouter as a gateway to various AI models for food analysis.

### Enhanced Deep Online Research
The IntelliCook System incorporates enhanced deep online research capabilities to improve the accuracy and detail of food analysis results:

1. **Comprehensive Search Strategy**
   - Multiple search query variations for better coverage
   - Integration with Wikipedia API for authoritative information
   - DuckDuckGo HTML search with enhanced link extraction
   - Serper API for reliable search results
   
2. **Source Diversity and Validation**
   - Extracts information from diverse sources
   - Implements consensus validation across multiple sources
   
3. **Improved Content Processing**
   - Enhanced content filtering to remove low-quality results
   - Better whitespace and formatting handling

4. **Advanced AI Processing**
   - Enhanced prompt with detailed task requirements
   - Extended token limit for comprehensive responses
   - Lower temperature setting for more consistent, factual responses
   - Structured output format with timing and source citation requirements

5. **Consensus Validation**
   - Cross-source validation mechanism
   - Ingredient frequency analysis
   - Dish name validation
   - Automated consensus reporting

### Analysis Process
1. Image sent to OpenRouter API for initial dish detection
2. If a dish is identified, perform web research using multiple sources
3. Validate information consensus across sources
4. Feed consolidated data to AI for final processing
5. Return structured results to frontend

### Response Processing
1. Image sent to OpenRouter API
2. AI analyzes image and generates structured response
3. Response formatted for frontend display
4. Results displayed in structured sections:
   - Detected Dish
   - Ingredients
   - Cooking Instructions
   - Nutritional Information

## Styling & UI

### Color Scheme
- Primary: #FF8C00 (Dark Orange)
- Secondary: #FF4500 (Orange Red)
- Accent: #FFA500 (Orange)
- Background: #1a1a1a (Dark)
- Cards: #2a2a2a (Card Background)

### Responsive Design
- Mobile-first approach
- Flexible grid layouts
- Media queries for different screen sizes
- Touch-friendly controls

### Animations
- Smooth fade-in effects
- Hover transformations
- Modal opening animations
- Notification transitions
- Glassmorphism effects with backdrop blur

## Deployment

### Server Requirements
- PHP 7.0 or higher
- MySQL 5.6 or higher
- cURL extension enabled
- Write permissions for uploads directory

### Configuration
1. Set database credentials in `db_config.php`
2. Ensure uploads directory is writable
3. Configure web server to serve PHP files
4. Set appropriate file permissions

### Security Considerations
- Passwords hashed using bcrypt
- Prepared statements for database queries
- Input validation and sanitization
- Secure session management
- CORS headers configured

### Performance Optimization
- Efficient database queries
- Optimized image handling
- Minimized HTTP requests
- Compressed assets
- Rate limiting for external API requests

## Maintenance

### Regular Tasks
- Database backups
- Log file monitoring
- API usage tracking
- Security updates

### Troubleshooting
- Check server error logs
- Verify database connectivity
- Test API key validity
- Review file permissions

## Future Enhancements

### Planned Features
1. Enhanced image preprocessing
2. Multi-language support
3. Export functionality (PDF, CSV)
4. Advanced filtering and search
5. Integration with nutrition databases
6. Mobile app development

### Scalability Considerations
- Database optimization
- Caching mechanisms
- Load balancing
- CDN integration

## Support

For issues or questions regarding the IntelliCook System, please contact the development team or refer to the project documentation.