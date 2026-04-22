<?php
//itt történik az adatbázis művelet. Itt kezelem az adatbázist.


include_once(__DIR__ . "/../bevetelek.php");


//Ez a repository osztály felel a kategóriák adatbázisból történő lekérdezéséért. Létrehozok egy adatbázis kapcsolatot, majd egy prepared statement segítségével lekérdezem az adatokat.
//A lekérdezés eredményét változókhoz kötöm, majd egy ciklus segítségével végigmegyek rajtuk, és minden rekordból egy objektumot hozok létre.
//Az objektumokat egy tömbbe gyűjtöm, amit a végén visszaadok.
//Ez a megoldás biztonságosabb és átláthatóbb, mert elkülöníti az adatkezelést az üzleti logikától.
class BevetelekRepo
{
  public static function getBevetelek(): array
  {
    $con = new mysqli("127.0.0.1", "root", "", "KoltsegNyilvantartoRendszer_SoronMonika"); //létre hozok egy adatbázis kapcsolatot a MySQL szerverhez.
    if ($con->connect_error) { //ellenőrzöm, hogy sikerült-e a kapcsolódás, és hiba esetén kivételt dobok.
      throw new Exception("DB kapcsolat hiba: " . $con->connect_error); //
    }
    $con->set_charset("utf8mb4"); //beállítom a karakterkódolást, hogy az ékezetes karakterek is helyesen működjenek.

    $stmt = $con->prepare("SELECT Bevetelek_Id, Osszeg, Datum, Kategoria_Id FROM Bevetelek;"); //Előkészítek egy SQL lekérdezést, amely a kategóriák táblából kérdezi le az adatokat.
    if (!$stmt) throw new Exception("SQL prepare hiba: " . $con->error); //prepare stmt- prepare statement használata biztonságosabb, mert segít megelőzni az SQL injection támadásokat. :
    if (!$stmt->execute()) throw new Exception("SQL execute hiba: " . $stmt->error);
    //Mi az a SQL Injection: egy támadási módszer, amikor a támadó rosszindulató SQL kódot juttat be az alkalmazásba.

    $stmt->bind_result($Bevetelek_Id, $Osszeg, $Datum, $Kategoria_Id); //az eredmény mezőit változókhoz kötöm, így soronként tudom feldolgozni az adatokat.

    $bevetelek = []; //az objektumoket egy tömbbe gyűjtöm, amit a végén visszaadok.
    while ($stmt->fetch()) { //egy ciklus segítségével végig megyek az eredményeken, és minden rekordból egy objektumot hozok létre.
      $bevetelek[] = new Bevetelek($Bevetelek_Id, (float)$Osszeg, $Datum, $Kategoria_Id); //az adatokat objektummá alakítom, így struktúrált formában tudom továbbadni a rendszernek.
    }

    $stmt->close();
    $con->close(); //a végén lezárom az adatbázis kapcsoaltot és az erőforrásokat.
    return $bevetelek;  //a metódus vissza adja a kategóriák listáját objektumok formájában.
  }

  //tényleges mentés itt jön létre: INSERT.
  public static function createBevetel(Bevetelek $bevetel): void
  {
    $con = new mysqli("127.0.0.1", "root", "", "KoltsegNyilvantartoRendszer_SoronMonika");
    if ($con->connect_error) {
      throw new Exception("DB kapcsolat hiba: " . $con->connect_error);
    }
    $con->set_charset("utf8mb4");

    $stmt = $con->prepare("INSERT INTO Bevetelek (Bevetelek_Id, Osszeg, Datum, Kategoria_Id) VALUES (?, ?, ?, ?)");
    if (!$stmt) throw new Exception("SQL prepare hiba: " . $con->error);

    $Bevetelek_Id  = $bevetel->getBevetelek_Id();
    $Osszeg = $bevetel->getOsszeg();
    $Datum = $bevetel->getDatum();
    $Kategoria_Id = $bevetel->getKategoria_Id();

    $stmt->bind_param("sdss", $Bevetelek_Id, $Osszeg, $Datum, $Kategoria_Id);
    if (!$stmt->execute()) throw new Exception("SQL execute hiba: " . $stmt->error);

    $stmt->close();
    $con->close();
  }


  public static function deleteBevetel(string $Bevetelek_Id): void
  {
    $con = new mysqli("127.0.0.1", "root", "", "KoltsegNyilvantartoRendszer_SoronMonika");
    if ($con->connect_error) {
      throw new Exception("DB kapcsolat hiba: " . $con->connect_error);
    }
    $con->set_charset("utf8mb4");

    $stmt = $con->prepare("DELETE FROM Bevetelek WHERE Bevetelek_Id=?");
    if (!$stmt) throw new Exception(("SQL prepare hiba: " . $con->error));

    $stmt->bind_param("s", $Bevetelek_Id);
    if (!$stmt->execute()) throw new Exception(("SQL execute hiba: " . $stmt->error));

    $stmt->close();
    $con->close();
  }

  public static function updateBevetel(string $Bevetelek_Id, float $Osszeg, string $Datum, string $Kategoria_Id): void
  {
    $con = new mysqli("127.0.0.1", "root", "", "KoltsegNyilvantartoRendszer_SoronMonika");
    if ($con->connect_error) {
      throw new Exception("DB kapcsolat hiba: " . $con->connect_error);
    }
    $con->set_charset("utf8mb4");

    $stmt = $con->prepare("UPDATE Bevetelek SET Osszeg=?, Datum=?, Kategoria_Id=? WHERE Bevetelek_Id=?");
    if (!$stmt) throw new Exception("SQL prepare hiba: " . $con->error);

    $stmt->bind_param("dsss", $Osszeg, $Datum, $Kategoria_Id, $Bevetelek_Id);
    if (!$stmt->execute()) throw new Exception("SQL execute hiba: " . $stmt->error);

    $stmt->close();
    $con->close();
  }
}
