==========================================
Feed Log, Profiles & Schedule Actions
==========================================

Requirements for automated feeding logs, feed profile CRUD and execution, and
feed schedule management in :need:`COMP__api__rest_service`.

.. sw_req:: Query Earliest Feed Log Timestamp
   :id: SW_REQ__api__load_feed_log_start
   :reqtype: Functional
   :safety: none
   :security: NO
   :status: valid
   :repo: aquariumcontrol-api
   :satisfied_by: COMP__api__rest_service
   :derived_from: SYS_REQ__api__expose_telemetry_and_config
   :verification_method: integration_test
   :tags: needs_impl, needs_itest
   :version: 1

   When invoked with ``action=load_feed_log_start``, ``api.php`` shall query
   ``feed_log`` ordered by ``timestamp ASC LIMIT 1`` using a prepared statement
   and return the earliest recorded timestamp object as JSON.

.. sw_req:: Query Feed Log by Date or Trailing Period
   :id: SW_REQ__api__load_feed_log
   :reqtype: Functional
   :safety: none
   :security: NO
   :status: valid
   :repo: aquariumcontrol-api
   :satisfied_by: COMP__api__rest_service
   :derived_from: SYS_REQ__api__expose_telemetry_and_config
   :verification_method: integration_test
   :tags: needs_impl, needs_itest
   :version: 1

   When invoked with ``action=load_feed_log``, ``api.php`` shall return
   ``timestamp``, ``feeder_on_time``, ``profile_id``, the left-joined
   ``feed_profiles.profile_name``, and the boolean ``aborted`` flag as a
   ``camelCase`` JSON array:

   * When query parameter ``date`` (``YYYY-MM-DD``) is provided, it shall filter
     entries whose timestamp matches that calendar date using a prepared
     statement and order results by ``timestamp DESC``.
   * Otherwise, it shall filter by trailing ``period`` (``7d`` for 7 days, or
     default ``24h`` for 1 day) and order results by ``timestamp ASC``.

.. sw_req:: Load All Feed Profiles
   :id: SW_REQ__api__load_feed_profiles
   :reqtype: Functional
   :safety: none
   :security: NO
   :status: valid
   :repo: aquariumcontrol-api
   :satisfied_by: COMP__api__rest_service
   :derived_from: SYS_REQ__api__expose_telemetry_and_config
   :verification_method: integration_test
   :tags: needs_impl, needs_itest
   :version: 1

   When invoked with ``action=load_feed_profiles``, ``api.php`` shall return all
   rows and phase columns from ``feed_profiles`` converted to ``camelCase`` JSON
   keys.

.. sw_req:: Create a New Feed Profile with Duplicate Check
   :id: SW_REQ__api__create_feed_profile
   :reqtype: Functional
   :safety: none
   :security: YES
   :status: valid
   :repo: aquariumcontrol-api
   :satisfied_by: COMP__api__rest_service
   :derived_from: SYS_REQ__api__expose_telemetry_and_config
   :verification_method: integration_test
   :tags: needs_impl, needs_itest
   :version: 1

   When invoked with ``POST`` ``action=create_feed_profile`` and JSON body
   containing ``profileName``, ``api.php`` shall reject non-``POST`` requests
   with HTTP ``405`` and missing parameters with HTTP ``400``, check whether a
   profile with that name already exists in ``feed_profiles`` (returning HTTP
   ``409`` on conflict), and otherwise insert the new profile via a prepared
   statement and return ``{"status": "success", "id": <insert_id>}`` (or HTTP
   ``500`` on insert failure).

.. sw_req:: Update Feed Profile Fields Dynamically
   :id: SW_REQ__api__update_feed_profile
   :reqtype: Functional
   :safety: none
   :security: YES
   :status: valid
   :repo: aquariumcontrol-api
   :satisfied_by: COMP__api__rest_service
   :derived_from: SYS_REQ__api__expose_telemetry_and_config
   :verification_method: integration_test
   :tags: needs_impl, needs_itest
   :version: 1

   When invoked with ``POST`` ``action=update_feed_profile`` and JSON body
   containing ``profileId`` plus one or more phase or metadata fields,
   ``api.php`` shall reject non-``POST`` requests with HTTP ``405`` and missing
   ``profileId`` with HTTP ``400``, translate all payload keys via
   ``convertKeysToSnakeCase()``, execute a prepared ``UPDATE feed_profiles``
   statement for the specified ``profile_id``, and return
   ``{"status": "success"}``.

.. sw_req:: Delete a Feed Profile by ID
   :id: SW_REQ__api__delete_feed_profile
   :reqtype: Functional
   :safety: none
   :security: YES
   :status: valid
   :repo: aquariumcontrol-api
   :satisfied_by: COMP__api__rest_service
   :derived_from: SYS_REQ__api__expose_telemetry_and_config
   :verification_method: integration_test
   :tags: needs_impl, needs_itest
   :version: 1

   When invoked with ``action=delete_feed_profile`` and query parameter
   ``profileId``, ``api.php`` shall return HTTP ``400`` if ``profileId`` is
   missing, and otherwise execute a prepared ``DELETE FROM feed_profiles`` for
   ``profile_id`` and return ``{"status": "deleted"}``.

.. sw_req:: Execute Feed Profile Remotely via aquarium_client
   :id: SW_REQ__api__execute_feed_profile
   :reqtype: Functional
   :safety: none
   :security: YES
   :status: valid
   :repo: aquariumcontrol-api
   :satisfied_by: COMP__api__rest_service
   :derived_from: SYS_REQ__food__execute_remote_profile
   :verification_method: integration_test
   :tags: needs_impl, needs_itest
   :version: 1

   When invoked with ``action=execute_feed_profile`` and query parameter
   ``profileId``, ``api.php`` shall return HTTP ``400`` if ``profileId`` is
   missing, verify via a prepared statement that the profile exists in
   ``feed_profiles`` (returning HTTP ``404`` if not found), escape
   ``profileId`` with ``escapeshellarg()``, invoke
   ``/usr/local/bin/aquarium_client feed execute <id>`` via
   ``executeCommand()`` (simulating execution when the binary is absent in
   development environments), and return ``{"status": "executed", "output":
   <output>}``.

.. sw_req:: Load Feed Schedule Entries with Profile Names
   :id: SW_REQ__api__load_feed_schedule
   :reqtype: Functional
   :safety: none
   :security: NO
   :status: valid
   :repo: aquariumcontrol-api
   :satisfied_by: COMP__api__rest_service
   :derived_from: SYS_REQ__api__expose_telemetry_and_config
   :verification_method: integration_test
   :tags: needs_impl, needs_itest
   :version: 1

   When invoked with ``action=load_feed_schedule``, ``api.php`` shall query
   ``timestamp``, ``profile_id``, ``is_weekly``, ``is_daily``, and the
   left-joined ``feed_profiles.profile_name`` from ``feed_schedule`` and return
   all entries as a ``camelCase`` JSON array.

.. sw_req:: Create a Feed Schedule Entry with Integrity Checks
   :id: SW_REQ__api__create_feed_schedule_entry
   :reqtype: Functional
   :safety: none
   :security: YES
   :status: valid
   :repo: aquariumcontrol-api
   :satisfied_by: COMP__api__rest_service
   :derived_from: SYS_REQ__api__expose_telemetry_and_config
   :verification_method: integration_test
   :tags: needs_impl, needs_itest
   :version: 1

   When invoked with ``POST`` ``action=create_feed_schedule_entry`` and JSON
   body containing ``profileId``, ``timestamp``, ``isWeekly``, and ``isDaily``,
   ``api.php`` shall reject non-``POST`` requests with HTTP ``405`` and missing
   fields with HTTP ``400``, verify that ``profileId`` exists in
   ``feed_profiles`` (HTTP ``409`` if absent) and that ``timestamp`` does not
   already exist in ``feed_schedule`` (HTTP ``409`` if duplicate), and insert
   the new schedule row via a prepared statement (HTTP ``500`` on failure).

.. sw_req:: Update a Feed Schedule Entry Transactionally
   :id: SW_REQ__api__update_feed_schedule_entry
   :reqtype: Functional
   :safety: none
   :security: YES
   :status: valid
   :repo: aquariumcontrol-api
   :satisfied_by: COMP__api__rest_service
   :derived_from: SYS_REQ__api__expose_telemetry_and_config
   :verification_method: integration_test
   :tags: needs_impl, needs_itest
   :version: 1

   When invoked with ``POST`` ``action=update_feed_schedule_entry`` and JSON
   body containing ``timestamp``, ``profileId``, ``isWeekly``, ``isDaily``, and
   ``timestampNew``, ``api.php`` shall reject non-``POST`` requests with HTTP
   ``405`` and missing fields with HTTP ``400``, execute a MariaDB transaction
   that deletes the existing ``feed_schedule`` row for ``timestamp`` and
   inserts the replacement row at ``timestampNew`` using prepared statements,
   and roll back with HTTP ``500`` if an exception occurs.

.. sw_req:: Delete a Feed Schedule Entry by Timestamp
   :id: SW_REQ__api__delete_feed_schedule_entry
   :reqtype: Functional
   :safety: none
   :security: YES
   :status: valid
   :repo: aquariumcontrol-api
   :satisfied_by: COMP__api__rest_service
   :derived_from: SYS_REQ__api__expose_telemetry_and_config
   :verification_method: integration_test
   :tags: needs_impl, needs_itest
   :version: 1

   When invoked with ``POST`` ``action=delete_feed_schedule_entry`` and JSON
   body containing ``timestamp``, ``api.php`` shall reject non-``POST``
   requests with HTTP ``405`` and missing ``timestamp`` with HTTP ``400``,
   delete the matching row from ``feed_schedule`` using a prepared statement,
   and return ``{"status": "deleted"}``.
