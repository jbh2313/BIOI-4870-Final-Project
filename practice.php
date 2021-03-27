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

$proteins = array("joseph", "bob", "carl", "lsjdflsd");
$query = new Query($drugs, $molecules, $interactions);
$query->createProperty("proteins", $proteins);
print_r($query->proteins);
$mysqli = new mysqli($server, $username, $password, $database);
echo $query->addSeparator($query->drugs, ",");

$mysqli->close();


?><br>



<br><a href="http://localhost:8000/index.html">Go Back To Homepage</a>
</body>
</html> 
