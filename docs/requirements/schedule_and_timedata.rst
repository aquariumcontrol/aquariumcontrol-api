=====================================
Actuator Schedule & Time Data Actions
=====================================

Requirements for daily actuator operation windows and 24-hour historical
time-series telemetry queries in :need:`COMP__api__rest_service`.

.. sw_req:: Load All Actuator Operation Windows
   :id: SW_REQ__api__load_actuator_schedule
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

   When invoked with ``action=load_actuator_schedule``, ``api.php`` shall query
   ``schedule_type``, ``start_time``, ``stop_time``, and ``is_active`` from
   ``schedule`` and return all rows as a ``camelCase`` JSON array.

.. sw_req:: Update All Four Actuator Operation Windows Transactionally
   :id: SW_REQ__api__update_actuator_schedule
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

   When invoked with ``POST`` ``action=update_actuator_schedule``, ``api.php``
   shall reject non-``POST`` requests with HTTP ``405`` and require all twelve
   JSON keys (``StartTime``, ``FinishTime``, ``IsActive`` for each of
   ``ballingRange``, ``refillRange``, ``ventilationRange``, and
   ``heatingRange``; HTTP ``400`` if any key is missing). It shall update all
   four rows in ``schedule`` inside a single MariaDB transaction using a
   prepared statement, rolling back and returning HTTP ``500`` on exception.

.. sw_req:: Query 24-Hour Historical Time-Series Telemetry
   :id: SW_REQ__api__load_time_data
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

   When invoked with ``action=load_time_data``, ``api.php`` shall query the
   trailing 24 hours (``timestamp > (CURRENT_TIMESTAMP() - INTERVAL 1 DAY)``)
   of the fifteen telemetry and actuator status columns from ``data``
   (``timestamp``, ``water_temperature``, ``water_temperature_filtered``,
   ``ph_value``, ``ph_value_filtered``, ``conductivity``,
   ``conductivity_filtered``, ``refill_in_progress``,
   ``tank_level_switch_position``, ``tank_level_switch_invalid``,
   ``tank_level_switch_position_stabilized``, ``surface_ventilation_status``,
   ``ambient_temperature``, ``ambient_humidity``, ``heater_status``) and return
   all rows as a ``camelCase`` JSON array.
