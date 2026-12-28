======================
Balling Dosing Actions
======================

Requirements for Balling mineral dosing log queries and setpoint management in
:need:`COMP__api__rest_service`.

.. sw_req:: Query Earliest Balling Log Timestamp
   :id: SW_REQ__api__load_balling_log_start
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

   When invoked with ``action=load_balling_log_start``, ``api.php`` shall query
   ``balling_log`` ordered by ``timestamp ASC LIMIT 1`` using a prepared
   statement and return the earliest recorded timestamp object as JSON.

.. sw_req:: Query Balling Dosing Log by Date or Trailing Period
   :id: SW_REQ__api__load_balling_log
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

   When invoked with ``action=load_balling_log``, ``api.php`` shall return
   ``timestamp``, ``pump_id``, ``dosing_volume``, the left-joined
   ``balling_set_vals.label``, and the boolean ``aborted`` flag as a
   ``camelCase`` JSON array:

   * When query parameter ``date`` (``YYYY-MM-DD``) is provided, it shall filter
     entries whose timestamp matches that calendar date using a prepared
     statement and order results by ``timestamp DESC``.
   * Otherwise, it shall filter by trailing ``period`` (``7d`` for 7 days, or
     default ``24h`` for 1 day) and order results by ``timestamp ASC``.

.. sw_req:: Load Balling Pump Setpoint Values
   :id: SW_REQ__api__load_balling_set_vals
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

   When invoked with ``action=load_balling_set_vals``, ``api.php`` shall query
   ``pump_id``, ``dosing_volume``, and ``label`` from ``balling_set_vals`` and
   return all rows as a ``camelCase`` JSON array.

.. sw_req:: Update Balling Pump Dosing Volume Setpoint
   :id: SW_REQ__api__update_balling_set_vals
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

   When invoked with ``POST`` ``action=update_balling_set_vals`` and JSON body
   containing ``dosingVolume`` and ``pumpId``, ``api.php`` shall reject
   non-``POST`` requests with HTTP ``405`` and missing fields with HTTP
   ``400``, update ``balling_set_vals.dosing_volume`` for ``pump_id`` using a
   prepared statement, and return ``{"status": "success"}``.

.. sw_req:: Execute Balling Dosing Profile Remotely via aquarium_client
   :id: SW_REQ__api__execute_balling_profile
   :reqtype: Functional
   :safety: none
   :security: YES
   :status: valid
   :repo: aquariumcontrol-api
   :satisfied_by: COMP__api__rest_service
   :derived_from: SYS_REQ__mineral__execute_manual_dosing
   :verification_method: integration_test
   :tags: needs_impl, needs_itest
   :version: 1

   When invoked with ``action=execute_balling_profile`` and query parameter
   ``pumpId``, ``api.php`` shall return HTTP ``400`` if ``pumpId`` is missing,
   verify via a prepared statement that the pump profile exists in
   ``balling_set_vals`` (returning HTTP ``404`` if not found), escape
   ``pumpId`` with ``escapeshellarg()``, invoke
   ``/usr/local/bin/aquarium_client balling execute <pumpId>`` via
   ``executeCommand()`` (simulating execution when the binary is absent in
   development environments), and return ``{"status": "executed", "output":
   <output>}``.
