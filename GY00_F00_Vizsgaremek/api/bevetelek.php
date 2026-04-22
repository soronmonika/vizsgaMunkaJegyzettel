<?php

//a költségnyílvántartó rendszer backend része PHP nyelven készült, és egy egyszerű REST API-t bíztosít a frontend számára.
//A REST szemléle, amely a HTTP protokollt használja az adatok kezelésére. A HTTP metódus jelzi a művelet típusát: GET esetén lekérem az adatokat, POST esetén új adatot hozok létre, PUT esetén módosítok, és DELETE esetén pedig törlöm
//Az api végpontjai a projekt api mappában találhatóak: ezek a fájlok fogadják a HTTP kérést, majd a kérés típusától függően végrehajtják a megfelelő műveletet.

//Ez az API végpont, amely a beérkező HTTP kérés típusát vizsgálja, és annak megfelelően hajt végre műveleteket.

include_once("../model/Repositories/BevetelekRepo.php");
header("Content-Type: application/json; charset=utf-8");

$method = $_SERVER["REQUEST_METHOD"]; // A kérés típusát így ellenőrzi a rendszer: pl: GET, POST, PUT, DELETE || ez határozzan meg, hogy milyen műveletet kell végrehajtani

//Ebben az esetben a GET kérés a bevételek lekérésére szolgál az adatbázisból..
if ($method == "GET") { //lekérés - kommunikáció módja
  $lista = BevetelekRepo::getBevetelek(); // a repository rétegen keresztül lekérem a bevételeket az adatbázisból.

  $adatok = []; //ÁTALAKÍTÁS
  foreach ($lista as $b) { //az adatokat egy új tömbbe rendezem, és csak a szükséges mezőket adom vissza.
    //tehát, nem az objektumokat adom vissza közvetlenül, hanem egy struktúrált tömböt készítek a frontend számára, JSON.
    $adatok[] = [
      "Bevetelek_Id" => $b->getBevetelek_Id(), //Az objektumból kinyerem a szükséges adatokat getter metódusok segítségével
      "Kategoria_Id" => $b->getKategoria_Id(),
      "Datum" => $b->getDatum(),
      "Osszeg" => $b->getOsszeg(),
    ];
  }
  echo json_encode($adatok); //az adatokat JSON formátumban küldöm vissza a kliensnek, emrt ez a frontend könnyen fel tudja dolgozni.
  exit; //A válasz elküldése után leállítom a script futását.
}

if ($method == "DELETE") {
  $Bevetel_Id = trim($_GET["Bevetel_Id"] ?? "");

  if ($Bevetel_Id == "") {
    http_response_code(400);
    echo json_encode(["error" => "Hiányzó Azonosító"]);
    exit;
  }

  BevetelekRepo::deleteBevetel($Bevetel_Id);
  echo json_encode(["ok" => true]);
  exit;
}


//PUT kérés esetén a kérés törzsét a php://input segítségével olvasom ki, mert PUT metódusnál nem használható a $_POST tömb. Az adatokat parse_str függvénnyel alakítom tömbbé, majd validálás után a repository rétegen keresztül SQL UPDATE művelettel módosítom az adatbázist. A válasz JSON formátumban kerül visszaküldésre.
//PUT kérés kezelés. csak akkor fut le, ha módosítani akarsz adatot.
if ($method == "PUT") {
  parse_str(file_get_contents("php://input"), $putData); //az adatok kiolvasása
  //file_get_contents("php://input")->kiolvassa a body-t
  //parse_str($putData) -> átalakítja tömbbé

  $Bevetelek_Id = trim($putData["Bevetelek_Id"] ?? "");
  $Osszeg = floatval($putData["Osszeg"] ?? 0);
  $Datum = trim($putData["Datum"] ?? "");
  $Kategoria_Id = trim($putData["Kategoria_Id"] ?? "");

  //validáció
  if ($Bevetelek_Id == "") { //adatok kinyerése || ha nincs d, akkor hibát küldök.
    http_response_code(400);
    echo json_encode(["error" => "Hiányzó ID"]);
    exit;
  }

  BevetelekRepo::updateBevetel($Bevetelek_Id, $Osszeg, $Datum, $Kategoria_Id);
  echo json_encode(["ok" => true]); //frontend-nek vissza, sikeres volt.
  exit;
}

http_response_code(405);
echo json_encode(["error" => "Nem támogatott metódus!"]);
