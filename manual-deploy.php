<?php

http_response_code(403);
header('Content-Type: text/plain; charset=UTF-8');
echo "Manual deployment script is disabled. Use SSH/CI deployment instead.";
