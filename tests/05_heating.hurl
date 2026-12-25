# Heating API integration tests: temperature setpoints and daily heating stats.

# 1. Reset test database to known baseline
GET {{base_url}}/test_reset_db.php
HTTP 200
[Asserts]
jsonpath "$.status" == "reset_complete"

# 2. Load initial heating setpoints
# [itest->SW_REQ__api__load_heating_set_vals]
GET {{base_url}}/api.php?action=load_heating_set_vals
[BasicAuth]
{{api_user}}: {{api_pass}}
HTTP 200
[Asserts]
jsonpath "$" count == 1
jsonpath "$[0].heatingSwitchOffTemp" toFloat == 26.0
jsonpath "$[0].heatingSwitchOnTemp" toFloat == 25.0

# 3. Reject non-POST on update_heating_set_vals with HTTP 405
# [itest->SW_REQ__api__update_heating_set_vals]
GET {{base_url}}/api.php?action=update_heating_set_vals
[BasicAuth]
{{api_user}}: {{api_pass}}
HTTP 405
[Asserts]
jsonpath "$.error" == "POST required"

# 4. Update heating setpoints
# [itest->SW_REQ__api__update_heating_set_vals]
POST {{base_url}}/api.php?action=update_heating_set_vals
[BasicAuth]
{{api_user}}: {{api_pass}}
{
  "heatingSwitchOnTemp": 24.45,
  "heatingSwitchOffTemp": 28.3
}
HTTP 200
[Asserts]
jsonpath "$.status" == "success"

# 5. Verify updated heating setpoints persisted
# [itest->SW_REQ__api__load_heating_set_vals]
GET {{base_url}}/api.php?action=load_heating_set_vals
[BasicAuth]
{{api_user}}: {{api_pass}}
HTTP 200
[Asserts]
jsonpath "$" count == 1
jsonpath "$[0].heatingSwitchOnTemp" toFloat == 24.45
jsonpath "$[0].heatingSwitchOffTemp" toFloat == 28.3

# 6. Load daily heating energy statistics
# [itest->SW_REQ__api__load_heating_stats]
GET {{base_url}}/api.php?action=load_heating_stats
[BasicAuth]
{{api_user}}: {{api_pass}}
HTTP 200
[Asserts]
jsonpath "$" count == 1
jsonpath "$[0].date" == "2025-11-25"
jsonpath "$[0].energy" toFloat == 1.1
jsonpath "$[0].ambientTempAverage" toFloat == 22.0
jsonpath "$[0].waterTempAverage" toFloat == 25.5
jsonpath "$[0].heatingControlRuntime" toInt == 72000
