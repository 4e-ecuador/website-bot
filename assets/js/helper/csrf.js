import { generateCsrfToken } from '../../controllers/csrf_protection_controller.js'

/*
 * Creates a stateless CSRF token for a fetch request: sets the double-submit cookie and returns
 * the matching header. Every request needs a new token, because the response clears the cookie.
 */
export function csrfHeaders() {
    const field = document.createElement('input')
    field.name = '_csrf_token'
    // The default of csrf_protection.cookie_name
    field.defaultValue = 'csrf-token'
    generateCsrfToken({ elements: [field] })

    return { 'X-CSRF-Token': field.value }
}
