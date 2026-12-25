=============================
PHP REST API Service Behavior
=============================

Level-2 software requirements (``sw_req``) for :need:`COMP__api__rest_service`
(``api.php``, ``db.php``, ``functions.php``).

.. sw_req:: Enforce HTTP Basic Authentication with Bcrypt Verification
   :id: SW_REQ__api__basic_auth_bcrypt
   :reqtype: Non-Functional
   :safety: none
   :security: YES
   :status: valid
   :repo: aquariumcontrol-api
   :satisfied_by: COMP__api__rest_service
   :derived_from: SYS_REQ__api__authenticate_requests
   :verification_method: integration_test
   :version: 1

   For every non-``OPTIONS`` request, ``api.php`` shall require HTTP Basic
   Authentication credentials, query the user's stored hash from MariaDB
   ``users`` via a prepared statement, verify the password with
   ``password_verify()``, and reject missing or invalid credentials with HTTP
   ``401 Unauthorized``.

.. sw_req:: Handle Browser CORS Preflight OPTIONS Requests
   :id: SW_REQ__api__cors_preflight
   :reqtype: Interface
   :safety: none
   :security: NO
   :status: valid
   :repo: aquariumcontrol-api
   :satisfied_by: COMP__api__rest_service
   :derived_from: SYS_REQ__api__expose_telemetry_and_config
   :verification_method: integration_test
   :version: 1

   Before evaluating HTTP Basic Authentication, ``api.php`` shall emit the CORS
   headers allowing ``GET``, ``POST``, and ``OPTIONS`` with ``Content-Type``
   and ``Authorization`` headers, and respond ``200 OK`` immediately to
   ``OPTIONS`` preflight requests so browser clients can invoke authenticated
   endpoints.

.. sw_req:: Serve Live Overview Telemetry from RAM-Disk Files
   :id: SW_REQ__api__live_overview_ramdisk
   :reqtype: Functional
   :safety: none
   :security: NO
   :status: valid
   :repo: aquariumcontrol-api
   :satisfied_by: COMP__api__rest_service
   :derived_from: SYS_REQ__api__expose_telemetry_and_config
   :verification_method: integration_test
   :version: 1

   On ``load_overview_signals`` and ``load_refill_state``, ``api.php`` shall
   read current sensor readings and actuator states from
   ``/var/local/aquarium-ctrl/*`` via ``getSignalValue()`` and return a
   ``camelCase`` JSON snapshot (falling back to deterministic CRC32 mock values
   only when files are absent in standalone test environments).

.. sw_req:: Query and Mutate MariaDB Configuration with Case Translation
   :id: SW_REQ__api__db_crud_and_case_conversion
   :reqtype: Functional
   :safety: none
   :security: YES
   :status: valid
   :repo: aquariumcontrol-api
   :satisfied_by: COMP__api__rest_service
   :derived_from: SYS_REQ__api__expose_telemetry_and_config
   :verification_method: integration_test
   :version: 1

   The API shall expose ``GET`` and ``POST`` actions for reading telemetry
   history and reading/updating Balling setpoints, heating/ventilation windows,
   actuator schedules, feed profiles, and feed schedules using prepared
   ``mysqli`` statements, translating JSON payloads between ``camelCase`` and
   database ``snake_case`` and enforcing HTTP ``405`` on wrong methods.

.. sw_req:: Bridge Authenticated Remote Control Commands to aquarium_client
   :id: SW_REQ__api__remote_command_bridge
   :reqtype: Functional
   :safety: none
   :security: YES
   :status: valid
   :repo: aquariumcontrol-api
   :satisfied_by: COMP__api__rest_service
   :derived_from: SYS_REQ__water__reset_errors_remotely, SYS_REQ__water__start_remotely, SYS_REQ__water__stop_remotely, SYS_REQ__food__execute_remote_profile
   :verification_method: integration_test
   :version: 1

   On ``set_refill_state`` (validated against ``reset``, ``start``, ``stop``)
   and ``execute_feed_profile`` (validated against existing ``feed_profiles``),
   ``api.php`` shall escape arguments with ``escapeshellarg()`` and invoke
   ``/usr/local/bin/aquarium_client`` to dispatch the corresponding binary
   command over POSIX message queues.
