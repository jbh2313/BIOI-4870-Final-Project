<html>
<body>

<?php
/* Error handling*/
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);


// Run the initialization sql script
exec('mysql < db.sql');

$drugs = array("oxycodone", "ethanol");
$molecules = array("protein");
$interactions = array("protein_protein", "miRNA_protein");

$server="localhost";
$username="jordanhernandez";
$password="";
$database="jordanhernandez";

$mysqli = new mysqli($server, $username, $password, $database);


//$pinteractInsrt = sqlInsert("protinteract", $stringIDA, $stringIDB, $reactScore);
//$protInsrt = sqlInsert("proteins", $protName, $stringID);
//$dgiInsrt = sqlInsert("dginteract", $entrezID, $drugID);
//$drugInsrt = sqlInsert("drugs", $drugName, $drugID);

// Prepared mysqli statements
$drugStmt = $mysqli->prepare("INSERT INTO drugs VALUES (?, ?)");
$geneStmt = $mysqli->prepare("INSERT INTO genes VALUES (?, ?, ?, ?)");
$dgiStmt = $mysqli->prepare("INSERT INTO dginteract VALUES (?, ?)");
$protStmt = $mysqli->prepare("INSERT INTO proteins VALUES (?, ?)");
$pintStmt = $mysqli->prepare("INSERT INTO protinteract VALUES (?, ?, ?)");

// Bound mysqli statements
$drugStmt->bind_param("ss", $drugName, $drugID);
$geneStmt->bind_param("ssss", $geneName, $genefullName, $entrezID, $interactID);
$dgiStmt->bind_param("ss", $entrezID, $drugID);
$protStmt->bind_param("ss", $protName, $stringID);
$pintStmt->bind_param("ssd", $stringIDA, $stringIDB, $reactScore);


function iterate($iter) 
{
    foreach ($iter as $item)
    {
        yield $item;
    }
}

function sqlInsert($table, ...$columns)
{
    $tempString = "";

    foreach ($columns as $column)
    {
        $tempString .= "'" . $column . "'" . ", ";
    }

    $tempString = chop($tempString, ", ");
    $insrt = "INSERT INTO " . $table . " VALUES(" . $tempString . ")";
    return $insrt;
}

class Query {
	public $drugs;
	public $molecules;
	public $interactions;

	function __construct($drugs, $molecules, $interactions)
	{
		$this->drugs = $drugs;
		$this->molecules = $molecules;
		$this->interactions = $interactions;
	}

    // Creates a new class property. Takes the property name and value
    // as arguments.
    function createProperty($propName, $propValue)
    {
        $this->{$propName} = $propValue;
    }

	// Converts elements of an object property array to a string with a 
	// desired separator between elements of the array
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

    function makeQuery($url)
    {
        // Initialize a CURL session.  
        $ch = curl_init();  
          
        // Return Page contents.  
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);  
          
        // Grab URL and pass it to the variable  
        curl_setopt($ch, CURLOPT_URL, $url);  
          
        $res = json_decode(curl_exec($ch));  

        return $res;
    }
}

$query = new Query($drugs, $molecules, $interactions);
$queryRes = array();
////DGI QUERY
$dgiUrl = "https://dgidb.org/api/v2/interactions.json?drugs=" . 
    $query->addSeparator($query->drugs, ",");


$dgiRes = $query->makeQuery($dgiUrl);  
$queryRes += array("genes" => array());
$query->createProperty("genes", array());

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

//////
//////
//////
////////
//////// $response = file_get_contents("https://string-db.org/api/json/network?identifiers=TP53%0dEGFR%0dCDK2&required_score=400");
//////// $response = json_decode($response);
//////// print_r($response);
//////
//////
//////
/////////STRING QUERY///
//////// Before querying with proteins, use the STRING protein resolution 
//////// table
////////$resolved = "https://string-db.org/api/json/get_string_ids?identifiers=" . $query->addSeparator($query->drugs,
////////
//////// $response = file_get_contents("https://string-db.org/api/json/network?identifiers=TP53%0dEGFR%0dCDK2&required_score=400");
//////// $response = json_decode($response);
//////// print_r($response);
//////
//////
//////
////
////
////$sqlRes = $mysqli->query("SELECT * FROM protinteract");
//
$queryRes += array("protein_protein" => array());
$sqlRes = $mysqli->query("SELECT proteins.protName FROM proteins JOIN " .
    "protinteract ON (protinteract.stringIDA=proteins.stringID OR " .
    "protinteract.stringIDB=proteins.stringID)");

foreach (iterate($sqlRes) as $row)
{
    
////    echo $row["stringIDA"] . ": " . $row["stringIDB"] . "<br>";
//    //echo $row["entrezID"] . ": " . $row["drugID"] . "<br>";
//    //printf("<br>%s", $row);
//    break;
    array_push($queryRes["protein_protein"], $row["protName"]);
}
print_r($queryRes["protein_protein"]);
//
//
////foreach ($query->drugs as $drug)
////{
////    $mysqli->query("INSERT INTO drugs VALUES('" . implode(array($drug)) . "')");
////}
//
////$sqlRes = $mysqli->query("SELECT * FROM drugs");
//
////foreach ($sqlRes as $row)
////{
////    print_r($row["drugName"]);
//    //printf("<br>%s", $row);
////}
//
//
//
//
//echo "<br>";
//
//
////foreach ($query as $field)
////{
////	print_r($field);
////}
//
//// // // DGIdb // // //
////
////$response = file_get_contents("https://dgidb.org/api/v2/interactions.json?drugs=cocaine");
////$response = json_decode($response);
//
//
////var_dump($response); vs print_r($response);
//// Object form of the JSON response
////var_dump($response->matchedTerms[0]['interactions']);
//
//// Array form (use json_decode true parameter)
////var_dump($response["matchedTerms"]);
//
//// General API template:
////print_r($response->matchedTerms[0]->interactions[x]);
////
//// where x is an int in the array. So each x is a new gene with more stuff
//// to parse.
////
////
////print_r($response->matchedTerms[0]->interactions);
//// // // // // // // //
//
//// // // STRINGdb // // //
////
//// Before querying with proteins, use the STRING protein resolution 
//// table
//// $resolved = https://string-db.org/api/json/get_string_ids?identifiers=p53%0dcdk2&species=9606
////
//// $response = file_get_contents("https://string-db.org/api/json/network?identifiers=TP53%0dEGFR%0dCDK2&required_score=400");
//// $response = json_decode($response);
//// print_r($response);
//// // // // // // // // //
// 
//
///*Always close your connection. 
// * Its a courtesy to your fellow users.
// */
//
$mysqli->close();


?><br>



<br><a href="http://localhost:8000/index.html">Go Back To Homepage</a>
</body>
</html> 
