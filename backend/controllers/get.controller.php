<?php

require_once "models/get.model.php";
require_once "traits/response.controller.trait.php";

class GetController
{
    use ResponseTrait;

    //-----> Get data from any table
    static public function getData($table, $select, $orderBy, $orderMode, $startAt, $endAt)
    {
        $response = GetModel::getData($table, $select, $orderBy, $orderMode, $startAt, $endAt);
        self::fncResponse($response, "getData");
    }

    //-----> Get data with filter from any table
    static public function getDataFilter($table, $select, $linkTo, $equalTo, $orderBy, $orderMode, $startAt, $endAt)
    {
        $response = GetModel::getDataFilter($table, $select, $linkTo, $equalTo, $orderBy, $orderMode, $startAt, $endAt);
        self::fncResponse($response, "getDataFilter");
    }
}