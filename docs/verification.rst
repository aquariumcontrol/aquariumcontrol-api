============================
REST API Postman Test Suite
============================

Integration test cases (``test_case`` / ``TC__``) backed by the nine Postman
collections under ``aquariumcontrol-api/postman/collections/``.

.. note::

   Run the Postman collections sequentially rather than in parallel: each
   collection invokes ``test_reset_db.php`` in its pre-request or setup step to
   reset the test database to a known baseline.

.. test_case:: Postman Collection — General (CORS, Auth, Hashing & Error Handling)
   :id: TC__api_postman__general
   :repo: aquariumcontrol-api
   :test_level: integration
   :framework: postman
   :file: postman/collections/General
   :result: not_run
   :fully_verifies: SW_REQ__api__cors_preflight, SW_REQ__api__basic_auth_bcrypt, SW_REQ__api__check_auth, SW_REQ__api__test_hash, SW_REQ__api__json_and_naming_conventions, SW_REQ__api__invalid_action_error
   :tags: api_postman
   :version: 1

   Exercises ``OPTIONS`` CORS preflight handling, HTTP Basic Auth rejection
   (``401``) and bcrypt acceptance (``200``), ``check_auth``, ``test_hash``,
   JSON response encoding and ``camelCase`` key formatting, and HTTP ``400``
   handling on missing or unknown ``action`` values.

.. test_case:: Postman Collection — Overview (Live RAM-Disk Signals)
   :id: TC__api_postman__overview
   :repo: aquariumcontrol-api
   :test_level: integration
   :framework: postman
   :file: postman/collections/Overview
   :result: not_run
   :fully_verifies: SW_REQ__api__load_overview_signals
   :tags: api_postman
   :version: 1

   Calls ``load_overview_signals`` and verifies all twelve ``camelCase`` JSON
   keys, string/float field typing, and deterministic mock fallback behavior
   when ``/var/local/aquarium-ctrl/*`` files are absent.

.. test_case:: Postman Collection — Balling (Logs & Dosing Setpoints)
   :id: TC__api_postman__balling
   :repo: aquariumcontrol-api
   :test_level: integration
   :framework: postman
   :file: postman/collections/Balling
   :result: not_run
   :fully_verifies: SW_REQ__api__load_balling_log_start, SW_REQ__api__load_balling_log, SW_REQ__api__load_balling_set_vals, SW_REQ__api__update_balling_set_vals
   :tags: api_postman
   :version: 1

   Verifies ``load_balling_log_start``, ``load_balling_log`` (``24h``, ``7d``,
   and specific ``date`` filtering with joined labels),
   ``load_balling_set_vals``, and ``update_balling_set_vals`` (including HTTP
   ``405`` on non-``POST`` and persistence check).

.. test_case:: Postman Collection — Feed (Logs, Profiles, Execution & Schedule)
   :id: TC__api_postman__feed
   :repo: aquariumcontrol-api
   :test_level: integration
   :framework: postman
   :file: postman/collections/Feed
   :result: not_run
   :fully_verifies: SW_REQ__api__load_feed_log_start, SW_REQ__api__load_feed_log, SW_REQ__api__load_feed_profiles, SW_REQ__api__create_feed_profile, SW_REQ__api__update_feed_profile, SW_REQ__api__delete_feed_profile, SW_REQ__api__execute_feed_profile, SW_REQ__api__load_feed_schedule, SW_REQ__api__create_feed_schedule_entry, SW_REQ__api__update_feed_schedule_entry, SW_REQ__api__delete_feed_schedule_entry
   :tags: api_postman
   :version: 1

   Exercises all eleven Feed endpoints: log queries, full CRUD on
   ``feed_profiles`` (including ``409`` duplicate name rejection and
   ``camelCase``-to-``snake_case`` dynamic updates), ``execute_feed_profile``
   (``400``/``404`` validation and command bridge invocation), and full CRUD
   plus transactional updates on ``feed_schedule``.

.. test_case:: Postman Collection — Heating (Setpoints & Daily Statistics)
   :id: TC__api_postman__heating
   :repo: aquariumcontrol-api
   :test_level: integration
   :framework: postman
   :file: postman/collections/Heating
   :result: not_run
   :fully_verifies: SW_REQ__api__load_heating_set_vals, SW_REQ__api__update_heating_set_vals, SW_REQ__api__load_heating_stats
   :tags: api_postman
   :version: 1

   Verifies ``load_heating_set_vals``, ``update_heating_set_vals`` (``POST``
   enforcement and setpoint overwrite), and ``load_heating_stats``.

.. test_case:: Postman Collection — Refill (Logs, Live State & Command Bridge)
   :id: TC__api_postman__refill
   :repo: aquariumcontrol-api
   :test_level: integration
   :framework: postman
   :file: postman/collections/Refill
   :result: not_run
   :fully_verifies: SW_REQ__api__load_refill_log_start, SW_REQ__api__load_refill_log, SW_REQ__api__load_refill_state, SW_REQ__api__set_refill_state
   :tags: api_postman
   :version: 1

   Verifies ``load_refill_log_start``, ``load_refill_log`` (trailing periods
   and specific ``date``), ``load_refill_state``, and ``set_refill_state``
   (allowlist validation for ``reset``/``start``/``stop``, HTTP ``400`` on
   invalid command, and command execution response).

.. test_case:: Postman Collection — Actuator Schedule (Operation Windows)
   :id: TC__api_postman__actuator_schedule
   :repo: aquariumcontrol-api
   :test_level: integration
   :framework: postman
   :file: postman/collections/Actuator schedule
   :result: not_run
   :fully_verifies: SW_REQ__api__load_actuator_schedule, SW_REQ__api__update_actuator_schedule
   :tags: api_postman
   :version: 1

   Verifies ``load_actuator_schedule`` and transactional
   ``update_actuator_schedule`` across all four actuator types (``balling``,
   ``refill``, ``ventilation``, ``heating``) including missing-parameter
   validation.

.. test_case:: Postman Collection — Time Data (24h Telemetry History)
   :id: TC__api_postman__time_data
   :repo: aquariumcontrol-api
   :test_level: integration
   :framework: postman
   :file: postman/collections/Time data
   :result: not_run
   :fully_verifies: SW_REQ__api__load_time_data
   :tags: api_postman
   :version: 1

   Calls ``load_time_data`` and verifies the 24-hour window filter and presence
   of all fifteen ``camelCase`` telemetry and status fields.

.. test_case:: Postman Collection — Ventilation (Temperature Setpoints)
   :id: TC__api_postman__ventilation
   :repo: aquariumcontrol-api
   :test_level: integration
   :framework: postman
   :file: postman/collections/Ventilation
   :result: not_run
   :fully_verifies: SW_REQ__api__load_ventilation_set_vals, SW_REQ__api__update_ventilation_set_vals
   :tags: api_postman
   :version: 1

   Verifies ``load_ventilation_set_vals`` and ``update_ventilation_set_vals``
   (``POST`` enforcement, threshold persistence, and ``camelCase`` response).
