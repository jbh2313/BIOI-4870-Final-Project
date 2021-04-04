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

$mysqli = new mysqli($server, $username, $password, $database);

//DGI QUERY
$dgiUrl = "https://dgidb.org/api/v2/interactions.json?drugs=" . 
    $query->addSeparator($query->drugs, ",");

$dgiRes = $query->makeQuery($dgiUrl);  

$query->createProperty("genes", array());


foreach(iterate($dgiRes->matchedTerms) as $drug)
{
    $drugName = strtolower($drug->searchTerm);
    $drugID = explode(':', $drug->conceptId, 2)[1];

    $drugInsrt = sqlInsert("drugs", $drugName, $drugID);
    $mysqli->query($drugInsrt);


    foreach(iterate($drug->interactions) as $gene)
    {
        $geneName = $gene->geneName;
        $genefullName = $gene->geneLongName;
        $entrezID = $gene->geneEntrezId;
        $interactID = $gene->interactionId;

        $geneInsrt = sqlInsert("genes", $geneName, $genefullName, $entrezID, $interactID);
        $mysqli->query($geneInsrt);
        array_push($query->genes, $geneName);
        $dgiInsrt = sqlInsert("dginteract", $entrezID, $drugID);
        $mysqli->query($dgiInsrt);

    }

}

////Array for resolved STRING protein names
$stringIDs = array();

$stringIDUrl = 
    "https://string-db.org/api/json/get_string_ids?identifiers=" . 
    $query->addSeparator(array_unique($query->genes), "%0d") . 
    "&species=9606";

$stringIDRes = $query->makeQuery($stringIDUrl);

foreach (iterate($stringIDRes) as $str)

{
    $protName = $str->preferredName;
    $stringID = $str->stringId;

    $protInsrt = sqlInsert("proteins", $protName, $stringID);
    $mysqli->query($protInsrt);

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

    $pinteractInsrt = sqlInsert("protinteract", $stringIDA, $stringIDB, $reactScore);
    $mysqli->query($pinteractInsrt);

}
//
//
//
////
//// $response = file_get_contents("https://string-db.org/api/json/network?identifiers=TP53%0dEGFR%0dCDK2&required_score=400");
//// $response = json_decode($response);
//// print_r($response);
//
//
//
/////STRING QUERY///
//// Before querying with proteins, use the STRING protein resolution 
//// table
////$resolved = "https://string-db.org/api/json/get_string_ids?identifiers=" . $query->addSeparator($query->drugs,
////
//// $response = file_get_contents("https://string-db.org/api/json/network?identifiers=TP53%0dEGFR%0dCDK2&required_score=400");
//// $response = json_decode($response);
//// print_r($response);
//
//
//


$sqlRes = $mysqli->query("SELECT * FROM protinteract");

foreach ($sqlRes as $row)
{
    echo $row["stringIDA"] . ": " . $row["stringIDB"] . "<br>";
    //echo $row["entrezID"] . ": " . $row["drugID"] . "<br>";
    //printf("<br>%s", $row);
    //break;
}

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
