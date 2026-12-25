# General API integration tests: CORS preflight, HTTP Basic Auth (bcrypt),
# check_auth, test_hash, JSON conventions, and invalid action handling.

# 1. Reset test database to known baseline
GET {{base_url}}/test_reset_db.php
HTTP 200
[Asserts]
jsonpath "$.status" == "reset_complete"

# 2. CORS preflight OPTIONS succeeds without authentication
# [itest->SW_REQ__api__cors_preflight]
OPTIONS {{base_url}}/api.php
HTTP 200
[Asserts]
header "Access-Control-Allow-Origin" == "*"
header "Access-Control-Allow-Methods" contains "GET"
header "Access-Control-Allow-Methods" contains "POST"
header "Access-Control-Allow-Methods" contains "OPTIONS"
header "Access-Control-Allow-Headers" contains "Content-Type"
header "Access-Control-Allow-Headers" contains "Authorization"
header "Access-Control-Max-Age" == "86400"

# 3. Missing credentials rejected with HTTP 401
# [itest->SW_REQ__api__basic_auth_bcrypt]
GET {{base_url}}/api.php?action=check_auth
HTTP 401
[Asserts]
header "Content-Type" contains "application/json"
jsonpath "$.error" == "Authentication required"

# 4. Wrong password rejected with HTTP 401
# [itest->SW_REQ__api__basic_auth_bcrypt]
GET {{base_url}}/api.php?action=check_auth
[BasicAuth]
{{api_user}}: wrong-password
HTTP 401
[Asserts]
header "Content-Type" contains "application/json"
jsonpath "$.error" == "Invalid credentials"

# 5. Unknown user rejected with HTTP 401
# [itest->SW_REQ__api__basic_auth_bcrypt]
GET {{base_url}}/api.php?action=check_auth
[BasicAuth]
unknown_user: {{api_pass}}
HTTP 401
[Asserts]
header "Content-Type" contains "application/json"
jsonpath "$.error" == "Invalid credentials"

# 6. Valid bcrypt credentials accepted by check_auth
# [itest->SW_REQ__api__basic_auth_bcrypt]
# [itest->SW_REQ__api__check_auth]
# [itest->SW_REQ__api__json_and_naming_conventions]
GET {{base_url}}/api.php?action=check_auth
[BasicAuth]
{{api_user}}: {{api_pass}}
HTTP 200
[Asserts]
header "Content-Type" contains "application/json"
jsonpath "$.status" == "authorized"
jsonpath "$.message" == "Credentials valid"

# 7. Password hash utility endpoint
# [itest->SW_REQ__api__test_hash]
GET {{base_url}}/api.php?action=test_hash&string=dummy
[BasicAuth]
{{api_user}}: {{api_pass}}
HTTP 200
[Asserts]
header "Content-Type" contains "application/json"
jsonpath "$.input" == "dummy"
jsonpath "$.hash" startsWith "$2y$"

# 8. Missing action parameter rejected with HTTP 400
# [itest->SW_REQ__api__invalid_action_error]
GET {{base_url}}/api.php
[BasicAuth]
{{api_user}}: {{api_pass}}
HTTP 400
[Asserts]
header "Content-Type" contains "application/json"
jsonpath "$.error" contains "Invalid or missing action"

# 9. Unknown action parameter rejected with HTTP 400
# [itest->SW_REQ__api__invalid_action_error]
GET {{base_url}}/api.php?action=nonexistent_action
[BasicAuth]
{{api_user}}: {{api_pass}}
HTTP 400
[Asserts]
header "Content-Type" contains "application/json"
jsonpath "$.error" contains "Invalid or missing action"
