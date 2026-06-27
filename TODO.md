- [x] Update register.php: stricter email validation (must be FILTER_VALIDATE_EMAIL AND domain must be @gamil.com or @rlsi.in; otherwise treat as phone)
- [x] Update register.html: add client-side validation for email-like inputs to prevent successful registration unless email matches allowed domains
- [ ] (After edits) Quick manual test: register with `aditikoparde` -> should fail/ask for valid email or mobile; register with valid `user@gamil.com` and `user@rlsi.in` -> should succeed

