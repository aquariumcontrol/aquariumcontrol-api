# Refill API integration tests: refill log queries, live RAM-disk state, and
# validated remote refill commands.

# 1. Reset test database to known baseline
GET {{base_url}}/test_reset_db.php
HTTP 200
[Asserts]
jsonpath "$.status" == "reset_complete"

# 2. Query earliest refill log timestamp and capture its calendar date
# [itest->SW_REQ__api__load_refill_log_start]
GET {{base_url}}/api.php?action=load_refill_log_start
[BasicAuth]
{{api_user}}: {{api_pass}}
HTTP 200
[Captures]
refill_log_date: jsonpath "$.timestamp" regex "^([0-9]{4}-[0-9]{2}-[0-9]{2})"
[Asserts]
jsonpath "$.timestamp" isString

# 3. Query refill log by trailing period (7d)
# [itest->SW_REQ__api__load_refill_log]
GET {{base_url}}/api.php?action=load_refill_log&period=7d
[BasicAuth]
{{api_user}}: {{api_pass}}
HTTP 200
[Asserts]
jsonpath "$" count == 1
jsonpath "$[0].timestamp" isString
jsonpath "$[0].duration" toFloat == 5.0
jsonpath "$[0].volume" toFloat == 2.0
jsonpath "$[0].errorCode" toInt == 1
jsonpath "$[0].aborted" == true

# 4. Query refill log by specific calendar date
# [itest->SW_REQ__api__load_refill_log]
GET {{base_url}}/api.php?action=load_refill_log&date={{refill_log_date}}
[BasicAuth]
{{api_user}}: {{api_pass}}
HTTP 200
[Asserts]
jsonpath "$" count == 1
jsonpath "$[0].volume" toFloat == 2.0
jsonpath "$[0].aborted" == true

# 5. Load current refill controller state from RAM-disk (or mock fallback)
# [itest->SW_REQ__api__load_refill_state]
GET {{base_url}}/api.php?action=load_refill_state
[BasicAuth]
{{api_user}}: {{api_pass}}
HTTP 200
[Asserts]
jsonpath "$.refillControlState" isString

# 6. Forward valid refill command ("reset")
# [itest->SW_REQ__api__set_refill_state]
GET {{base_url}}/api.php?action=set_refill_state&command=reset
[BasicAuth]
{{api_user}}: {{api_pass}}
HTTP 200
[Asserts]
jsonpath "$.status" == "executed"
jsonpath "$.output" isString

# 7. Reject invalid refill command with HTTP 400
# [itest->SW_REQ__api__set_refill_state]
GET {{base_url}}/api.php?action=set_refill_state&command=invalid_cmd
[BasicAuth]
{{api_user}}: {{api_pass}}
HTTP 400
[Asserts]
jsonpath "$.error" == "Invalid command"
