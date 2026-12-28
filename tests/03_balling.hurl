# Balling API integration tests: dosing log queries and setpoint CRUD.

# 1. Reset test database to known baseline
GET {{base_url}}/test_reset_db.php
HTTP 200
[Asserts]
jsonpath "$.status" == "reset_complete"

# 2. Query earliest Balling log timestamp and capture its calendar date
# [itest->SW_REQ__api__load_balling_log_start]
GET {{base_url}}/api.php?action=load_balling_log_start
[BasicAuth]
{{api_user}}: {{api_pass}}
HTTP 200
[Captures]
balling_log_date: jsonpath "$.timestamp" regex "^([0-9]{4}-[0-9]{2}-[0-9]{2})"
[Asserts]
header "Content-Type" contains "application/json"
jsonpath "$.timestamp" isString

# 3. Query Balling log by trailing period (7d)
# [itest->SW_REQ__api__load_balling_log]
GET {{base_url}}/api.php?action=load_balling_log&period=7d
[BasicAuth]
{{api_user}}: {{api_pass}}
HTTP 200
[Asserts]
header "Content-Type" contains "application/json"
jsonpath "$" count == 1
jsonpath "$[0].timestamp" isString
jsonpath "$[0].pumpId" toInt == 1
jsonpath "$[0].dosingVolume" toFloat == 2.0
jsonpath "$[0].label" == "Ca"
jsonpath "$[0].aborted" == false

# 4. Query Balling log by specific calendar date
# [itest->SW_REQ__api__load_balling_log]
GET {{base_url}}/api.php?action=load_balling_log&date={{balling_log_date}}
[BasicAuth]
{{api_user}}: {{api_pass}}
HTTP 200
[Asserts]
jsonpath "$" count == 1
jsonpath "$[0].pumpId" toInt == 1
jsonpath "$[0].label" == "Ca"
jsonpath "$[0].aborted" == false

# 5. Load initial Balling setpoints
# [itest->SW_REQ__api__load_balling_set_vals]
GET {{base_url}}/api.php?action=load_balling_set_vals
[BasicAuth]
{{api_user}}: {{api_pass}}
HTTP 200
[Asserts]
jsonpath "$" count == 2
jsonpath "$[0].pumpId" toInt == 1
jsonpath "$[0].dosingVolume" toFloat == 0.6
jsonpath "$[0].label" == "Ca"
jsonpath "$[1].pumpId" toInt == 2
jsonpath "$[1].dosingVolume" toFloat == 0.5
jsonpath "$[1].label" == "Mg"

# 6. Reject non-POST on update_balling_set_vals with HTTP 405
# [itest->SW_REQ__api__update_balling_set_vals]
GET {{base_url}}/api.php?action=update_balling_set_vals
[BasicAuth]
{{api_user}}: {{api_pass}}
HTTP 405
[Asserts]
jsonpath "$.error" == "POST required"

# 7. Reject missing required parameters with HTTP 400
# [itest->SW_REQ__api__update_balling_set_vals]
# [itest->SW_REQ__api__json_and_naming_conventions]
POST {{base_url}}/api.php?action=update_balling_set_vals
[BasicAuth]
{{api_user}}: {{api_pass}}
{
  "pumpId": 1
}
HTTP 400
[Asserts]
jsonpath "$.error" contains "Missing parameter"

# 8. Update pump 1 dosing volume
# [itest->SW_REQ__api__update_balling_set_vals]
POST {{base_url}}/api.php?action=update_balling_set_vals
[BasicAuth]
{{api_user}}: {{api_pass}}
{
  "pumpId": 1,
  "dosingVolume": 0.45
}
HTTP 200
[Asserts]
jsonpath "$.status" == "success"

# 9. Verify updated Balling setpoints persisted
# [itest->SW_REQ__api__load_balling_set_vals]
GET {{base_url}}/api.php?action=load_balling_set_vals
[BasicAuth]
{{api_user}}: {{api_pass}}
HTTP 200
[Asserts]
jsonpath "$" count == 2
jsonpath "$[0].pumpId" toInt == 1
jsonpath "$[0].dosingVolume" toFloat == 0.45
jsonpath "$[1].pumpId" toInt == 2
jsonpath "$[1].dosingVolume" toFloat == 0.5

# 10. Reject missing pumpId on execute_balling_profile with HTTP 400
# [itest->SW_REQ__api__execute_balling_profile]
GET {{base_url}}/api.php?action=execute_balling_profile
[BasicAuth]
{{api_user}}: {{api_pass}}
HTTP 400
[Asserts]
jsonpath "$.error" == "Missing pumpId"

# 11. Reject unknown pumpId on execute_balling_profile with HTTP 404
# [itest->SW_REQ__api__execute_balling_profile]
GET {{base_url}}/api.php?action=execute_balling_profile&pumpId=9999
[BasicAuth]
{{api_user}}: {{api_pass}}
HTTP 404
[Asserts]
jsonpath "$.error" == "Balling profile not found"

# 12. Execute existing Balling profile via aquarium_client (or dev simulation)
# [itest->SW_REQ__api__execute_balling_profile]
GET {{base_url}}/api.php?action=execute_balling_profile&pumpId=1
[BasicAuth]
{{api_user}}: {{api_pass}}
HTTP 200
[Asserts]
jsonpath "$.status" == "executed"
jsonpath "$.output" isString
