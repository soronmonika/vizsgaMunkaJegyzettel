<?php

function betoltes(string $class): void
{
  $path1 = __DIR__ . "/../model/" . $class . ".php";
  $path2 = __DIR__ . "/../model/Repositories/" . $class . ".php";

  if (file_exists($path1)) {
    include_once($path1);
    return;
  }
  if (file_exists($path2)) {
    include_once($path2);
    return;
  }
}
spl_autoload_register("betoltes");


function kalkulatorView(string $error = "", string $success = ""): void
{
  $ErrorUzenet = $error;
  $SuccessUzenet = $success;

  include_once(__DIR__ . "/../view/A_JS_kalkulator_fooldal.php");
}


function tablaView(string $error = ""): void
{
  $bevetelek = BevetelekRepo::getBevetelek() ?? [];
  $kiadasok = KiadasokRepo::getKiadasok() ?? [];
  include_once(__DIR__ . "/../view/B_TablakMegjelenitese_1_oldal.php");
}

function post(string $kulcs, string $default = ""): string
{
  return array_key_exists($kulcs, $_POST) ? trim((string)$_POST[$kulcs]) : $default;
}

function tudatossagView(string $error = ""): void
{
  include_once(__DIR__ . "/../view/C_Megtakaritasok_koltesiSzokasok_3_oldal.php");
}

function nyomtatvanyokView(string $error = ""): void
{
  include_once(__DIR__ . "/../view/D_Linkek_4_oldal.php");
}

//a mentés indítása a controllerben történik, de a ténylegesen adatbázis műveletet a respository végzni.
function bevetelMentes(): void
{ //először ellenőrzöm, hogy a dátum ki van-e töltve
  $Datum = post("Datum");
  if ($Datum === "") {
    kalkulatorView("A bevétel dátuma kötelező!");
    return;
  }


  $mappa = [ //ezután végig megyek a különböző kategóriákon, és ha egy mezőben van érték, akkor létrehozok egy új objektumot, majd elmentem az adatbázisban.
    //$mappa= a mappa, egy asszociatív tömb, ami összekapcsolja a form mezőneveket az adatbázis kategória azonosítókkal. Így nem kell minden mezőt külön kezelni, hanem egy ciklussal dinamikusan tudom feldolgozni őket.
    "jovedelem" => "B_JOVEDELEM",  //összekapcsolja a form mező neveket az adatbázis kategóriákkal.
    "cafateria" => "B_CAF",
    "CsaladiPotlek" => "B_CSPOT",
    "MellekAllas" => "B_M_ALLAS",
    "Anyasagi" => "B_ANYASAGI",
    "CsaladiTamogatas" => "B_CS_TAMO",
    "EgyebBevetelek" => "B_EGYEB",
  ];
  $mentettSorok = 0;

  //foreach ciklussal végigmegyek az űrlap mezőkön, kiolvasom az értéket, és csak a pozitív összegeket mentem el. Minden bevételhez objektumot hozok létre, amit a resporitory rétegen keresztül mentek adatbázisba.
  foreach ($mappa as $mezoNev => $Kategoria_Id) {
    $Osszeg = (float) post($mezoNev, "0"); //Érték kiolvasása POST-ból. post(...) kiveszi az űrlap adatát, ha nincs érték 0
    if ($Osszeg > 0) { //ha van érték csak akkor mentünk. Nagyon fontos, nem kerül üres adat, az adatbázisba.
      $Bevetelek_Id = uniqid("B_"); //elmenti egyedi ID generálok
      $bevetel = new Bevetelek($Bevetelek_Id, $Osszeg, $Datum, $Kategoria_Id); //itt létre hozok egy bevétel objektumot.((Ez már tiszta kód+oop gondolkodás))
      BevetelekRepo::createBevetel($bevetel); //mentés adatbázisban(Repository). itt nem SQL-t írok, hanem egy repot kezelek. tehát itt hívja meg a mentést.
      $mentettSorok++; //számláló mentése.
    }
  }

  if ($mentettSorok == 0) { //ha nem adok semmit, kiírja, hogy:
    kalkulatorView("Nem mentettél semmit: adj meg legalább egy bevételt!");
    return;
  }

  kalkulatorView("", "Sikeresen mentetted a bevételeket ($mentettSorok sor)");
}


//A kiadás mnetés hasonló logikával működik, csak több kategóriát kezel. Itt is egy ciklusssal dolgozom fel az adatokat, és csak azokat mentem el, ahol ténylegesen van megadott összeg.
function kiadasMentes(): void
{
  $Datum = post("Datum");
  if ($Datum === "") {
    kalkulatorView("A kiadás dátuma kötelező!");
    return;
  }

  $mappa = [
    // REZSI
    "RezsiViz"      => "K_REZSI_VIZ",
    "RezsiVillany"  => "K_REZSI_VILLANY",
    "RezsiSzemet"   => "K_REZSI_SZEMET",
    "RezsiTv"       => "K_REZSI_TV",
    "RezsiInternet" => "K_REZSI_INTERNET",
    "RezsiBiztositasok" => "K_REZSI_BIZTOSITAS",
    "RezsiJavitasok" => "K_REZSI_JAVITAS",
    "RezsiEgyeb"     => "K_REZSI_EGYEB",

    // KÖZLEKEDÉS
    "KozlJavitas"      => "K_KOZL_JAVITAS",
    "KozlBiztositas" => "K_KOZL_BIZT",
    "KozlAdok" => "K_KOZL_ADO",
    "KozlTank" => "K_KOZL_TANK",
    "KozlBerlet" => "K_KOZL_BERL",
    "KozlEgyeb" => "K_KOZL_EGYEB",

    //TÖRLESZTÉSEK
    "TorlesztesekOssz" => "K_TORLESZTES",

    // ELŐFIZETÉS
    "ElofizStreaming" => "K_ELOFIZ_STREAM",
    "ElofizTelefon"   => "K_ELOFIZ_TEL",

    //OKTATÁS
    "Oktatas" => "K_OKTATAS",

    // VÁSÁRLÁS
    "VasarElelmiszer" => "K_VASAR_ELELM",
    "VasarRuhazkodas" => "K_VASAR_RUHA",
    "VasarEgeszseg" => "K_VASAR_EGESZ",
    "VasarMenza" => "K_VASAR_MENZA",
    "VasarEtterem" => "K_VASAR_ETTEREM",
    "VasarEgyeb" => "K_VASAR_EGYEB",
    "VasarOnline" => "K_VASAR_ONLINE",


    // SZABADIDŐ
    "SzabadidoSzorakoz" => "K_SZABAD_SZOR",
    "SzabadidoUdules" => "K_SZABAD_UDULES",
    "SzabadidoHobbi" => "K_SZABAD_HOBBI",
    "SzabadidoEgyeb" => "K_SZABAD_EGYEB",

    // AJÁNDÉK
    "Ajandekozas" => "K_AJAND",

    //RENDKÍVÜLI
    "RendkivuliButor" => "K_REND_BUTOR",
    "RendkivuliGepek" => "K_REND_GEPEK",
    "RendkivuliFelujitas" => "K_REND_FELU",
  ];

  $mentettSorok = 0;

  foreach ($mappa as $mezoNev => $Kategoria_Id) {
    $Osszeg = (float) post($mezoNev, "0"); //és csak azokat mentem el, ahol van összeg.

    if ($Osszeg > 0) {
      $Kiadasok_Id = uniqid("Ki_");

      $kiadasok = new Kiadasok($Kiadasok_Id, $Osszeg, $Datum, $Kategoria_Id);
      KiadasokRepo::createKiadas($kiadasok);

      $mentettSorok++;
    }
  }

  if ($mentettSorok == 0) {
    kalkulatorView("Nem mentettél semmit : adj meg legalább egy kiadás összeget!");
    return;
  }

  kalkulatorView("", "Sikeresen mentetted a kiadásokat ($mentettSorok sor)");
}

//A main függvény kezeli a bejövő kéréseket és irányítja a feldolgozást.
function main(): void //ez dönt, mit kell csinálni.
{
  if ($_SERVER["REQUEST_METHOD"] == "POST") { //ellenőrzöm, hogy POST kérés érkezett-e, mert a mentési műveletek így törénnek.
    //Hibakezelés:
    try {  //ha bármi van -> nem omlik össze, kap vissza jelzést a user.
      //try-catch blokkot használok a hibák kezelésére, hogy a felhasználó visszajelzést kapjon hiba esetén.
      $Mentes = post("Mentes");

      if ($Mentes == "BevetelMentes") {
        bevetelMentes();
        return;
      }
      if ($Mentes == "KiadasMentes") {
        kiadasMentes();
        return;
      }
      kalkulatorView("Ismeretlen mentés típus!"); //védelem, validáció
      return;
    } catch (Exception $error) { //elkapja a hibát
      kalkulatorView("Hiba történt: " . $error->getMessage()); //kiírja
      return; //megállítja a riturn a futást. ha nincs return, továbbfutna...
    }
  }
  //A bejövő kérés alapján eldöntöm, hogy bevétel vagy kiadás mentés történik, és ennek megfelelő függvényt hívok meg.



  $oldal = array_key_exists("oldal", $_GET) ? $_GET["oldal"] : "kalkulator";

  switch ($oldal) {
    case "kalkulator":
      kalkulatorView();
      return;

    case "tabla":
      tablaView();
      return;

    case "tudatossag":
      tudatossagView();
      return;

    case "nyomtatvanyok":
      nyomtatvanyokView();
      return;

    default:
      kalkulatorView();
      return;
  }
}

main();
