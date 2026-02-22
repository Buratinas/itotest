# Concurrency test strategy note

Use a **deterministic service-level test** for capacity race-condition coverage:

1. Test `RegistrationService::register()` directly.
2. Mock `RegistrationRepository::countForEvent()` around the capacity boundary.
3. Verify lock behavior contract by asserting the service requests `EntityManager::find(..., LockMode::PESSIMISTIC_WRITE)` before counting/persisting.
4. Keep browser/HTTP tests focused on user-visible outcomes (validation, success, full-capacity rejection), while this service-level test documents and protects the lock-based capacity guard.

This avoids flaky timing dependence from dual-transaction integration tests while still validating the concurrency design.
