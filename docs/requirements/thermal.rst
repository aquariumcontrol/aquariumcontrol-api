=============================
Heating & Ventilation Actions
=============================

Requirements for heating setpoints, heating energy statistics, and surface
ventilation setpoints in :need:`COMP__api__rest_service`.

.. sw_req:: Load Heating Temperature Setpoints
   :id: SW_REQ__api__load_heating_set_vals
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

   When invoked with ``action=load_heating_set_vals``, ``api.php`` shall query
   ``heating_switch_off_temp`` and ``heating_switch_on_temp`` from
   ``heating_set_vals`` and return the rows as a ``camelCase`` JSON array.

.. sw_req:: Update Heating Temperature Setpoints
   :id: SW_REQ__api__update_heating_set_vals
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

   When invoked with ``POST`` ``action=update_heating_set_vals`` and JSON body
   containing ``heatingSwitchOnTemp`` and ``heatingSwitchOffTemp``, ``api.php``
   shall reject non-``POST`` requests with HTTP ``405`` and missing fields with
   HTTP ``400``, update ``heating_set_vals`` via a prepared statement
   overwriting the stored temperature thresholds, and return
   ``{"status": "success"}``.

.. sw_req:: Load Daily Heating Energy Statistics
   :id: SW_REQ__api__load_heating_stats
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

   When invoked with ``action=load_heating_stats``, ``api.php`` shall query
   ``date``, ``energy``, ``ambient_temp_average``, ``water_temp_average``, and
   ``heating_control_runtime`` from ``heating_stats`` and return all rows as a
   ``camelCase`` JSON array.

.. sw_req:: Load Surface Ventilation Temperature Setpoints
   :id: SW_REQ__api__load_ventilation_set_vals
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

   When invoked with ``action=load_ventilation_set_vals``, ``api.php`` shall
   query ``ventilation_switch_off_temp`` and ``ventilation_switch_on_temp``
   from ``ventilation_set_vals`` and return the rows as a ``camelCase`` JSON
   array.

.. sw_req:: Update Surface Ventilation Temperature Setpoints
   :id: SW_REQ__api__update_ventilation_set_vals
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

   When invoked with ``POST`` ``action=update_ventilation_set_vals`` and JSON
   body containing ``ventilationSwitchOnTemp`` and
   ``ventilationSwitchOffTemp``, ``api.php`` shall reject non-``POST`` requests
   with HTTP ``405`` and missing fields with HTTP ``400``, update
   ``ventilation_set_vals`` via a prepared statement overwriting the stored
   temperature thresholds, and return ``{"status": "success"}``.
