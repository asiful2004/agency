# Arodx Agency Website

## Overview

Arodx Agency is a professional WordPress development and web design agency website built as a static frontend portfolio. The website showcases the agency's services, portfolio, team, and provides a contact interface for potential clients. It's designed as a modern, responsive marketing website to attract clients looking for WordPress development, WooCommerce solutions, SEO optimization, and digital services.

## User Preferences

Preferred communication style: Simple, everyday language.

## System Architecture

### Frontend Architecture
The project follows a traditional multi-page website structure using vanilla HTML, CSS, and JavaScript:

- **Static HTML Pages**: Five main pages (index, services, portfolio, team, contact) with semantic HTML5 structure
- **CSS Organization**: Modular CSS with separate files for main styles (`style.css`) and responsive design (`responsive.css`)
- **JavaScript Modules**: Separated JavaScript functionality with `main.js` for core functionality and `contact.js` for form handling
- **Component-Based Design**: Reusable UI components like navigation, cards, and modals across pages

### Design System
- **CSS Custom Properties**: Centralized design tokens for colors, typography, spacing, and shadows
- **Mobile-First Responsive Design**: Progressive enhancement approach starting from mobile devices
- **Bootstrap Integration**: Bootstrap 5 framework for grid system and utility classes
- **Custom Styling**: Extensive custom CSS overriding Bootstrap defaults for brand-specific design

### Technology Stack
- **Frontend Framework**: Vanilla JavaScript with Bootstrap 5
- **Styling**: Custom CSS with CSS variables and responsive design
- **Icons**: Font Awesome 6.5.1 for consistent iconography
- **Fonts**: Google Fonts (Inter family) for modern typography
- **Animations**: AOS (Animate On Scroll) library for scroll-triggered animations

### JavaScript Architecture
- **Class-Based Components**: Object-oriented approach for form handling (`ContactFormHandler` class)
- **Event-Driven Programming**: DOM event listeners for user interactions
- **Performance Optimization**: Lazy loading, debounced scroll events, and efficient DOM manipulation
- **Feature Modules**: Separated concerns for navigation, animations, form validation, and portfolio filtering

### User Experience Features
- **Loading Spinner**: Page load indication for better perceived performance
- **Smooth Scrolling**: Enhanced navigation experience with scroll effects
- **Form Validation**: Real-time client-side validation for contact forms
- **Animation System**: Scroll-triggered animations using AOS library
- **Responsive Navigation**: Mobile-optimized navigation with hamburger menu

## External Dependencies

### CDN Resources
- **Bootstrap 5.3.2**: CSS framework for responsive design and components
- **Font Awesome 6.5.1**: Icon library for UI elements
- **Google Fonts**: Inter font family for typography
- **AOS Library 2.3.1**: Animate On Scroll library for scroll animations

### Development Dependencies
The project uses external CDN resources exclusively, avoiding local package management. This approach provides:
- Fast loading times through CDN edge servers
- Automatic caching benefits
- Reduced build complexity
- Easy deployment as static files

### Browser Compatibility
- Modern browser support (ES6+ JavaScript features)
- Progressive enhancement for older browsers
- Responsive design for all device sizes
- Accessibility features built into the markup structure