# Ventilation API integration tests: temperature setpoints read/update.

# 1. Reset test database to known baseline
GET {{base_url}}/test_reset_db.php
HTTP 200
[Asserts]
jsonpath "$.status" == "reset_complete"

# 2. Load initial ventilation setpoints
# [itest->SW_REQ__api__load_ventilation_set_vals]
GET {{base_url}}/api.php?action=load_ventilation_set_vals
[BasicAuth]
{{api_user}}: {{api_pass}}
HTTP 200
[Asserts]
jsonpath "$" count == 1
jsonpath "$[0].ventilationSwitchOffTemp" toFloat == 27.0
jsonpath "$[0].ventilationSwitchOnTemp" toFloat == 28.0

# 3. Reject non-POST on update_ventilation_set_vals with HTTP 405
# [itest->SW_REQ__api__update_ventilation_set_vals]
GET {{base_url}}/api.php?action=update_ventilation_set_vals
[BasicAuth]
{{api_user}}: {{api_pass}}
HTTP 405
[Asserts]
jsonpath "$.error" == "POST required"

# 4. Update ventilation setpoints
# [itest->SW_REQ__api__update_ventilation_set_vals]
POST {{base_url}}/api.php?action=update_ventilation_set_vals
[BasicAuth]
{{api_user}}: {{api_pass}}
{
  "ventilationSwitchOnTemp": 28.45,
  "ventilationSwitchOffTemp": 23.3
}
HTTP 200
[Asserts]
jsonpath "$.status" == "success"

# 5. Verify updated ventilation setpoints persisted
# [itest->SW_REQ__api__load_ventilation_set_vals]
GET {{base_url}}/api.php?action=load_ventilation_set_vals
[BasicAuth]
{{api_user}}: {{api_pass}}
HTTP 200
[Asserts]
jsonpath "$" count == 1
jsonpath "$[0].ventilationSwitchOnTemp" toFloat == 28.45
jsonpath "$[0].ventilationSwitchOffTemp" toFloat == 23.3
