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
$interactions = array("protein-protein");

$server="localhost";
$username="jordanhernandez";
$password="";
$database="jordanhernandez";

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
}

$query = new Query($drugs, $molecules, $interactions);

$mysqli = new mysqli($server, $username, $password, $database);

//$mysqli->query("DROP TABLE IF EXISTS drugs");
//$mysqli->query("CREATE TABLE drugs");

// From URL to get webpage contents  

///DGI QUERY///
$url = "https://dgidb.org/api/v2/interactions.json?drugs=" . $query->addSeparator($query->drugs, ",");

  
// Initialize a CURL session.  
$ch = curl_init();  
  
// Return Page contents.  
curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);  
  
// Grab URL and pass it to the variable  
curl_setopt($ch, CURLOPT_URL, $url);  
  
$dgiRes = curl_exec($ch);  
  
$dgiRes = json_decode($dgiRes);
//print_r($result->matchedTerms[1]);

$geneArr = array();
for ($i = 0; $i < count($dgiRes->matchedTerms); $i++)
{
    $drug = $dgiRes->matchedTerms[$i];
	$drugName = strtolower($drug->searchTerm);
    $drugID = explode(':', $drug->conceptId, 2)[1];
    //print_r($drug);

    $drugInsrt = sqlInsert("drugs", $drugName, $drugID);
    $mysqli->query($drugInsrt);

    for ($j = 0; $j < count($drug->interactions); $j++)
    {
        $gene = $drug->interactions[$j];
        $geneName = $gene->geneName;
        $genefullName = $gene->geneLongName;
        $entrezID = $gene->geneEntrezId;
        $interactID = $gene->interactionId;

        $geneInsrt = sqlInsert("genes", $geneName, $genefullName, $entrezID, $interactID);
        $mysqli->query($geneInsrt);
        array_push($geneArr, $geneName);
        $dgiInsrt = sqlInsert("dginteract", $entrezID, $drugID);
        $mysqli->query($dgiInsrt);
        //echo $geneName . "<br>";

    }
}

$resolvedArr = array();

///STRING QUERY///
// Before querying with proteins, use the STRING protein resolution 
// table
$url = "https://string-db.org/api/json/get_string_ids?identifiers=" . $query->addSeparator(array_unique($geneArr), "%0d") . "&species=9606";

// Initialize a CURL session.  
$ch = curl_init();  
  
// Return Page contents.  
curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);  
  
// Grab URL and pass it to the variable  
curl_setopt($ch, CURLOPT_URL, $url);  
  
$resolved = curl_exec($ch);  
$resolved = json_decode($resolved);

//print_r($resolved);

for ($i = 0; $i < count($resolved); $i++)
{
    $protName = $resolved[$i]->preferredName;
    $stringID = $resolved[$i]->stringId;

    $protInsrt = sqlInsert("proteins", $protName, $stringID);
    $mysqli->query($protInsrt);

    array_push($resolvedArr, $resolved[$i]->stringId);

}

$url = "https://string-db.org/api/json/network?identifiers=" . $query->addSeparator($resolvedArr, "%0d") . "&species=9606";

// Initialize a CURL session.  
$ch = curl_init();  
  
// Return Page contents.  
curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);  
  
// Grab URL and pass it to the variable  
curl_setopt($ch, CURLOPT_URL, $url);  
  
$stringRes = curl_exec($ch);  
$stringRes = json_decode($stringRes);
//print_r($stringRes);
//echo "<br>";

for ($i = 0; $i < count($stringRes); $i+=2)
{
    $stringIDA = $stringRes[$i]->stringId_A;
    $stringIDB = $stringRes[$i]->stringId_B;
    $reactScore = $stringRes[$i]->score;

    $pinteractInsrt = sqlInsert("protinteract", $stringIDA, $stringIDB, $reactScore);
    $mysqli->query($pinteractInsrt);
    //print_r($stringRes[$i]);
    //echo "<br>";
    //echo $stringIDA . ":" . $stringIDB . ":" . $reactScore . "<br>";

}



//
// $response = file_get_contents("https://string-db.org/api/json/network?identifiers=TP53%0dEGFR%0dCDK2&required_score=400");
// $response = json_decode($response);
// print_r($response);



///STRING QUERY///
// Before querying with proteins, use the STRING protein resolution 
// table
//$resolved = "https://string-db.org/api/json/get_string_ids?identifiers=" . $query->addSeparator($query->drugs,
//
// $response = file_get_contents("https://string-db.org/api/json/network?identifiers=TP53%0dEGFR%0dCDK2&required_score=400");
// $response = json_decode($response);
// print_r($response);



$sqlRes = $mysqli->query("SELECT * FROM protinteract");

foreach ($sqlRes as $row)
{
   echo $row["stringIDA"] . ": " . $row["stringIDB"] . "<br>";
   //echo $row["entrezID"] . ": " . $row["drugID"] . "<br>";
    //printf("<br>%s", $row);
    //break;
}


//foreach ($query->drugs as $drug)
//{
//    $mysqli->query("INSERT INTO drugs VALUES('" . implode(array($drug)) . "')");
//}

//$sqlRes = $mysqli->query("SELECT * FROM drugs");

//foreach ($sqlRes as $row)
//{
//    print_r($row["drugName"]);
    //printf("<br>%s", $row);
//}




echo "<br>";


//foreach ($query as $field)
//{
//	print_r($field);
//}

// // // DGIdb // // //
//
//$response = file_get_contents("https://dgidb.org/api/v2/interactions.json?drugs=cocaine");
//$response = json_decode($response);


//var_dump($response); vs print_r($response);
// Object form of the JSON response
//var_dump($response->matchedTerms[0]['interactions']);

// Array form (use json_decode true parameter)
//var_dump($response["matchedTerms"]);

// General API template:
//print_r($response->matchedTerms[0]->interactions[x]);
//
// where x is an int in the array. So each x is a new gene with more stuff
// to parse.
//
//
//print_r($response->matchedTerms[0]->interactions);
// // // // // // // //

// // // STRINGdb // // //
//
// Before querying with proteins, use the STRING protein resolution 
// table
// $resolved = https://string-db.org/api/json/get_string_ids?identifiers=p53%0dcdk2&species=9606
//
// $response = file_get_contents("https://string-db.org/api/json/network?identifiers=TP53%0dEGFR%0dCDK2&required_score=400");
// $response = json_decode($response);
// print_r($response);
// // // // // // // // //
 

/*Always close your connection. 
 * Its a courtesy to your fellow users.
 */

$mysqli->close();


?><br>



<br><a href="http://localhost:8000/index.html">Go Back To Homepage</a>
</body>
</html> 
