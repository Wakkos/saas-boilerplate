<?php

include_once "models/connection.php";

$fullRoute = ltrim($_SERVER['REQUEST_URI'], '/');
if (isset($_SERVER['QUERY_STRING'])) {
  $fullRoute .= '?' . $_SERVER['QUERY_STRING'];
}
$routesArray = explode('/', $fullRoute);
$routesArray = array_filter($routesArray);

//-----> No API request
if (count($routesArray) == 0) {
  $json = array(
    'status' => 404,
    'result' => 'SaaS Boilerplate API - Not Found'
  );
  echo json_encode($json, http_response_code($json["status"]));
  return;
}

//-----> API Request with table
if (count($routesArray) == 1 && isset($_SERVER['REQUEST_METHOD'])) {

  $table = explode("?", $routesArray[0])[0];

  // Public endpoints that don't require authentication
  if ($table == "health" && $_SERVER['REQUEST_METHOD'] == "GET") {
    $json = array(
      'status' => 200,
      'message' => 'SaaS Boilerplate API is running',
      'timestamp' => date('c'),
      'version' => '1.0.0'
    );
    echo json_encode($json, http_response_code($json["status"]));
    return;
  }

  // Stripe webhook endpoint (no auth required, uses signature verification)
  if ($table == "stripe" && $_SERVER['REQUEST_METHOD'] == "POST" && isset($_GET['webhook'])) {
    include "services/stripe_webhook.php";
    return;
  }

  // Authentication required for all other endpoints
  if (!isset(getallheaders()["Auth"]) || getallheaders()["Auth"] != Connection::apikey()) {
    $json = array(
      'status' => 401,
      'Auth' => isset(getallheaders()["Auth"]) ? getallheaders()["Auth"] : 'Nothing here',
      'result' => 'Not Authorized'
    );
    echo json_encode($json, http_response_code($json["status"]));
    exit;
  }

  //-----> Get Request Response
  if ($_SERVER['REQUEST_METHOD'] == "GET") {
    include "services/get.php";
  }

  //-----> POST Request Response
  if ($_SERVER['REQUEST_METHOD'] == "POST") {
    include "services/post.php";
  }

  //-----> PUT Request Response
  if ($_SERVER['REQUEST_METHOD'] == "PUT") {
    include "services/put.php";
  }

  //-----> DELETE Request Response
  if ($_SERVER['REQUEST_METHOD'] == "DELETE") {
    include "services/delete.php";
  }
}