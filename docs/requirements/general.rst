=======================================
General, Authentication & Conventions
=======================================

Cross-cutting protocol, authentication, CORS, JSON formatting, and error
handling requirements for :need:`COMP__api__rest_service`.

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
   :tags: needs_impl, needs_itest
   :version: 1

   Before evaluating HTTP Basic Authentication, ``api.php`` shall emit the CORS
   headers ``Access-Control-Allow-Origin: *``,
   ``Access-Control-Allow-Methods: GET, POST, OPTIONS``,
   ``Access-Control-Allow-Headers: Content-Type, Authorization``, and
   ``Access-Control-Max-Age: 86400``, and immediately terminate ``OPTIONS``
   preflight requests with HTTP ``200 OK``.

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
   :tags: needs_impl, needs_itest
   :version: 1

   For every non-``OPTIONS`` request, ``api.php`` shall require HTTP Basic
   Authentication credentials (``PHP_AUTH_USER`` / ``PHP_AUTH_PW``), look up
   the stored password hash in the MariaDB ``users`` table using a prepared
   statement, verify the supplied password with ``password_verify()``, and
   reject missing credentials, unknown users, or hash mismatches with HTTP
   ``401 Unauthorized``.

.. sw_req:: Provide Credential Validation Action (check_auth)
   :id: SW_REQ__api__check_auth
   :reqtype: Functional
   :safety: none
   :security: YES
   :status: valid
   :repo: aquariumcontrol-api
   :satisfied_by: COMP__api__rest_service
   :derived_from: SYS_REQ__api__authenticate_requests
   :verification_method: integration_test
   :tags: needs_impl, needs_itest
   :version: 1

   When invoked with ``action=check_auth`` after passing HTTP Basic
   Authentication, ``api.php`` shall respond with HTTP ``200`` and the JSON
   payload ``{"status": "authorized", "message": "Credentials valid"}``.

.. sw_req:: Compute Password Hash Utility Action (test_hash)
   :id: SW_REQ__api__test_hash
   :reqtype: Functional
   :safety: none
   :security: YES
   :status: valid
   :repo: aquariumcontrol-api
   :satisfied_by: COMP__api__rest_service
   :derived_from: SYS_REQ__api__authenticate_requests
   :verification_method: integration_test
   :tags: needs_impl, needs_itest
   :version: 1

   When invoked with ``action=test_hash`` and query parameter ``string``,
   ``api.php`` shall compute a hash using ``password_hash($input,
   PASSWORD_DEFAULT)`` and return ``{"input": <string>, "hash": <hash>}`` as
   JSON.

.. sw_req:: Apply JSON Response Encoding, Case Conversion, and Parameter Validation
   :id: SW_REQ__api__json_and_naming_conventions
   :reqtype: Interface
   :safety: none
   :security: NO
   :status: valid
   :repo: aquariumcontrol-api
   :satisfied_by: COMP__api__rest_service
   :derived_from: SYS_REQ__api__expose_telemetry_and_config
   :verification_method: integration_test
   :tags: needs_impl, needs_itest
   :version: 1

   The API helper layer (``functions.php``) shall encode all responses as JSON
   with ``Content-Type: application/json``, recursively convert outgoing
   database ``snake_case`` keys to ``camelCase`` (``convertKeysToCamelCase`` /
   ``sendJson``), recursively convert incoming JSON ``camelCase`` keys to
   ``snake_case`` while keeping ``pump1`` and ``pump2`` intact
   (``convertKeysToSnakeCase``), and reject requests missing required input
   parameters with HTTP ``400`` (``requireParams``).

.. sw_req:: Reject Unknown or Missing Action Parameters
   :id: SW_REQ__api__invalid_action_error
   :reqtype: Interface
   :safety: none
   :security: NO
   :status: valid
   :repo: aquariumcontrol-api
   :satisfied_by: COMP__api__rest_service
   :derived_from: SYS_REQ__api__expose_telemetry_and_config
   :verification_method: integration_test
   :tags: needs_impl, needs_itest
   :version: 1

   When the ``action`` query parameter is omitted or does not match a
   registered endpoint, ``api.php`` shall respond with HTTP ``400`` and a JSON
   error payload indicating an invalid or missing action parameter.
