<html>
<body>
<?php

/* Error handling*/
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);


/* Run the initialization sql script */
exec('mysql < db.sql');

/* Variables for mysqli to start */
$server="localhost";
$username="jordanhernandez";
$password="";
$database="jordanhernandez";

$mysqli = new mysqli($server, $username, $password, $database);

/* Prepared mysqli statements */
$drugStmt = $mysqli->prepare("INSERT INTO drugs VALUES (?, ?)");
$geneStmt = $mysqli->prepare("INSERT INTO genes VALUES (?, ?, ?, ?)");
$dgiStmt = $mysqli->prepare("INSERT INTO dginteract VALUES (?, ?)");
$protStmt = $mysqli->prepare("INSERT INTO proteins VALUES (?, ?)");
$pintStmt = $mysqli->prepare("INSERT INTO protinteract VALUES (?, ?, ?)");

/* Bound mysqli statements */
$drugStmt->bind_param("ss", $drugName, $drugID);
$geneStmt->bind_param("ssss", $geneName, $genefullName, $entrezID, $interactID);
$dgiStmt->bind_param("ss", $entrezID, $drugID);
$protStmt->bind_param("ss", $protName, $stringID);
$pintStmt->bind_param("ssd", $stringIDA, $stringIDB, $reactScore);


/* Generator function for efficient use of looping */
function iterate($iter) 
{
    foreach ($iter as $item)
    {
        yield $item;
    }
}

class Query 
{
	public $drugs;
	public $molecules;
	public $interactions;

	function __construct($drugs, $molecules, $interactions)
	{
		$this->drugs = $drugs;
		$this->molecules = $molecules;
		$this->interactions = $interactions;
	}

	/* 
    Converts elements of an object property array to a string with a 
	desired separator between elements of the array 
    */
	function addSeparator($objArr, $sepChar)
	{
		$temp = "";

		foreach ($objArr as $item)
		{
		$temp .= (string) $item . $sepChar;
		}

		$temp = chop($temp, $sepChar);
		return $temp;
	}



    /* 
    Querying function. It uses CURL to communicate with the APIs
    for outside databases 
    */
    function makeQuery($url)
    {
        /* Initialize a CURL session */
        $ch = curl_init();  
          
        /* Return Page contents */
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);  
          
        /* Grab URL and pass it to the variable */
        curl_setopt($ch, CURLOPT_URL, $url);  
          
        /* Decode the API's JSON response */
        $res = json_decode(curl_exec($ch));  

        return $res;
    }
}
/////////////////////////
header("Content-Type: application/json; charset=UTF-8");
$req = json_decode($_POST["x"], false);

$query = new Query($req->drugs, $req->molecules, $req->interactions);
/////////////////////////////

/* API results stored in this variable */
$queryRes = array();
$queryRes += array("genes" => array());
$queryRes += array("proteins" => array());
$queryRes += array("protein_protein" => array());

////DGI QUERY
$dgiUrl = "https://dgidb.org/api/v2/interactions.json?drugs=" . 
    $query->addSeparator($query->drugs, ",");


$dgiRes = $query->makeQuery($dgiUrl);  

foreach(iterate($dgiRes->matchedTerms) as $drug)
{
    $drugName = strtolower($drug->searchTerm);
    $drugID = explode(':', $drug->conceptId, 2)[1];

    $drugStmt->execute();

    foreach(iterate($drug->interactions) as $gene)
    {
        $geneName = $gene->geneName;
        $genefullName = $gene->geneLongName;
        $entrezID = $gene->geneEntrezId;
        $interactID = $gene->interactionId;

        $geneStmt->execute();
        $dgiStmt->execute();
        array_push($queryRes["genes"], $geneName);

    }

}



$queryRes["genes"] = array_unique($queryRes["genes"]);
$queryRes["proteins"] = $queryRes["genes"];

////Array for resolved STRING protein names
$stringIDs = array();

$stringIDUrl = 
    "https://string-db.org/api/json/get_string_ids?identifiers=" . 
    $query->addSeparator($queryRes["genes"], "%0d") . "&species=9606";

$stringIDRes = $query->makeQuery($stringIDUrl);

foreach (iterate($stringIDRes) as $str)

{
    $protName = $str->preferredName;
    $stringID = $str->stringId;
    
    $protStmt->execute();
    array_push($stringIDs, $str->stringId);


}

$stringProtUrl = "https://string-db.org/api/json/network?identifiers=" . 
    $query->addSeparator($stringIDs, "%0d") . "&species=9606";

$stringProtRes = $query->makeQuery($stringProtUrl);

for ($i = 0; $i < count($stringProtRes); $i+=2)
{
    $stringIDA = $stringProtRes[$i]->stringId_A;
    $stringIDB = $stringProtRes[$i]->stringId_B;
    $reactScore = $stringProtRes[$i]->score;

    $pintStmt->execute();
}


$sqlRes = $mysqli->query("SELECT proteins.protName FROM proteins JOIN " .
    "protinteract ON (protinteract.stringIDA=proteins.stringID OR " .
    "protinteract.stringIDB=proteins.stringID)");

foreach (iterate($sqlRes) as $row)
{
   array_push($queryRes["protein_protein"], $row["protName"]);
}

//$sqlRes = $mysqli->query("SELECT )");



$mysqli->close();

// Send json response back
echo json_encode($queryRes);

 
?>
</html>
</body>
