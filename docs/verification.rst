============================
REST API Postman Test Suite
============================

Integration test cases (``test_case`` / ``TC__``) backed by the Postman
collections under ``aquariumcontrol-api/postman/collections/``.

.. test_case:: Verify HTTP Basic Auth Rejection and Bcrypt Acceptance
   :id: TC__api_postman__basic_auth_bcrypt
   :repo: aquariumcontrol-api
   :test_level: integration
   :framework: postman
   :result: not_run
   :fully_verifies: SW_REQ__api__basic_auth_bcrypt
   :tags: api_postman
   :version: 1

   Execute ``check_auth`` and protected endpoints without credentials, with
   wrong password, and with valid bcrypt-verified credentials, confirming HTTP
   ``401`` on failure and ``200`` on success.

.. test_case:: Verify CORS Preflight OPTIONS Handling
   :id: TC__api_postman__cors_preflight
   :repo: aquariumcontrol-api
   :test_level: integration
   :framework: postman
   :result: not_run
   :fully_verifies: SW_REQ__api__cors_preflight
   :tags: api_postman
   :version: 1

   Send an unauthenticated ``OPTIONS`` request to ``api.php`` and confirm HTTP
   ``200`` with ``Access-Control-Allow-Methods`` and
   ``Access-Control-Allow-Headers`` permitting ``Authorization`` and
   ``Content-Type``.

.. test_case:: Verify Live Overview and Refill State RAM-Disk Endpoints
   :id: TC__api_postman__live_overview_ramdisk
   :repo: aquariumcontrol-api
   :test_level: integration
   :framework: postman
   :result: not_run
   :fully_verifies: SW_REQ__api__live_overview_ramdisk
   :tags: api_postman
   :version: 1

   Call ``load_overview_signals`` and ``load_refill_state`` and verify JSON
   ``camelCase`` schema completeness and numeric/string typing.

.. test_case:: Verify Database CRUD and Case Conversion Endpoints
   :id: TC__api_postman__db_crud_and_case_conversion
   :repo: aquariumcontrol-api
   :test_level: integration
   :framework: postman
   :result: not_run
   :fully_verifies: SW_REQ__api__db_crud_and_case_conversion
   :tags: api_postman
   :version: 1

   Exercise Balling, Feed, Heating, Ventilation, Schedule, and TimeData
   ``load_*`` / ``create_*`` / ``update_*`` / ``delete_*`` endpoints in the
   Postman collection and confirm persistence and HTTP ``405`` method checks.

.. test_case:: Verify Remote Feed Execution and Refill State Command Bridge
   :id: TC__api_postman__remote_command_bridge
   :repo: aquariumcontrol-api
   :test_level: integration
   :framework: postman
   :result: not_run
   :fully_verifies: SW_REQ__api__remote_command_bridge
   :tags: api_postman
   :version: 1

   Invoke ``set_refill_state`` (valid & invalid commands) and
   ``execute_feed_profile`` (existing & non-existent profile IDs) and confirm
   input validation (``400`` / ``404``) and successful execution forwarding.
