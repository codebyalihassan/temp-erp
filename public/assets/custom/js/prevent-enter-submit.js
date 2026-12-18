/**
 * Global script to prevent Enter key from submitting forms
 * This prevents accidental form submissions when user presses Enter
 */
(function() {
    'use strict';

    // Prevent Enter key from submitting forms
    document.addEventListener('keydown', function(e) {
        // Check if Enter key is pressed
        if (e.key === 'Enter' || e.keyCode === 13) {
            const target = e.target;
            
            // Allow Enter in textareas (for new lines)
            if (target.tagName === 'TEXTAREA') {
                return true; // Allow default behavior for textareas
            }
            
            // Allow Enter in specific inputs that explicitly allow it
            // Check for data-allow-enter attribute
            if (target.hasAttribute('data-allow-enter')) {
                return true; // Allow Enter for this element
            }
            
            // Check if it's inside a specific container that allows Enter
            // (like chat containers with data-allow-enter-container attribute)
            const allowEnterContainer = target.closest('[data-allow-enter-container]');
            if (allowEnterContainer) {
                return true; // Allow Enter for this container
            }
            
            // For all other input fields, prevent form submission
            if (target.tagName === 'INPUT' || target.tagName === 'SELECT') {
                // Find the form containing this input
                const form = target.closest('form');
                
                // If inside a form, prevent submission
                if (form) {
                    e.preventDefault();
                    e.stopPropagation();
                    return false;
                }
            }
        }
    }, true); // Use capture phase to catch early

    // Also prevent form submission via Enter key on form elements directly
    document.addEventListener('keypress', function(e) {
        if (e.key === 'Enter' || e.keyCode === 13) {
            const target = e.target;
            
            // Allow Enter in textareas
            if (target.tagName === 'TEXTAREA') {
                return true;
            }
            
            // Allow Enter in elements with data-allow-enter attribute
            if (target.hasAttribute('data-allow-enter')) {
                return true;
            }
            
            // Allow Enter in containers marked with data-allow-enter-container
            if (target.closest('[data-allow-enter-container]')) {
                return true;
            }
            
            // Prevent Enter submission in input fields
            if (target.tagName === 'INPUT') {
                const form = target.closest('form');
                if (form && target.type !== 'submit' && target.type !== 'button') {
                    e.preventDefault();
                    e.stopPropagation();
                    return false;
                }
            }
        }
    }, true);

    // Prevent default submit behavior when Enter is pressed on submit buttons
    // Only allow actual click events to submit
    document.addEventListener('submit', function(e) {
        // Check if this submit was triggered by Enter key
        // We can't directly detect this, but we prevent Enter on inputs above
        // This handler is just for extra safety
    });
})();

