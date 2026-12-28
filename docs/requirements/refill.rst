===========================
Fresh Water Refill Actions
===========================

Requirements for fresh water refill logs, RAM-disk refill controller state, and
remote refill command forwarding in :need:`COMP__api__rest_service`.

.. sw_req:: Query Earliest Refill Log Timestamp
   :id: SW_REQ__api__load_refill_log_start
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

   When invoked with ``action=load_refill_log_start``, ``api.php`` shall query
   ``refill_log`` ordered by ``timestamp ASC LIMIT 1`` using a prepared
   statement and return the earliest recorded timestamp object as JSON.

.. sw_req:: Query Refill Log by Date or Trailing Period
   :id: SW_REQ__api__load_refill_log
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

   When invoked with ``action=load_refill_log``, ``api.php`` shall return
   ``timestamp``, ``duration``, ``volume``, ``error_code``, and the boolean
   ``aborted`` flag from ``refill_log`` as a ``camelCase`` JSON array:

   * When query parameter ``date`` (``YYYY-MM-DD``) is provided, it shall filter
     entries whose timestamp matches that calendar date using a prepared
     statement and order results by ``timestamp DESC``.
   * Otherwise, it shall filter by trailing ``period`` (``7d`` for 7 days, or
     default ``24h`` for 1 day).

.. sw_req:: Serve Current Refill Controller State from RAM-Disk
   :id: SW_REQ__api__load_refill_state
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

   When invoked with ``action=load_refill_state``, ``api.php`` shall read
   ``/var/local/aquarium-ctrl/refillctrl`` as a string via ``getSignalValue()``
   and return ``{"refillControlState": <value>}`` as JSON.

.. sw_req:: Forward Validated Refill Commands via aquarium_client
   :id: SW_REQ__api__set_refill_state
   :reqtype: Functional
   :safety: none
   :security: YES
   :status: valid
   :repo: aquariumcontrol-api
   :satisfied_by: COMP__api__rest_service
   :derived_from: SYS_REQ__water__reset_errors_remotely, SYS_REQ__water__start_remotely, SYS_REQ__water__stop_remotely
   :verification_method: integration_test
   :tags: needs_impl, needs_itest
   :version: 1

   When invoked with ``action=set_refill_state`` and query parameter
   ``command``, ``api.php`` shall validate ``command`` against the strict
   allowlist ``reset``, ``start``, ``stop`` (returning HTTP ``400`` otherwise),
   escape the argument with ``escapeshellarg()``, invoke
   ``/usr/local/bin/aquarium_client refill <command>`` via ``executeCommand()``
   (simulating execution when the binary is absent in development
   environments), and return ``{"status": "executed", "output": <output>}``.
