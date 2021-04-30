# BIOI-4870-Final-Project
This is a README for my final project. The project isn't currently working, though it was working before the PHP crash. Now it says there's an "Access Denied" error when I try to instantiate a new instance of mysqli in PHP. I think that would be an admin issue that I couldn't fix. Regardless, here's the rest of the README!

File descriptions:

db.sql - Database initiation script. Run by query.php. A brief description of individual tables is found in the comments for this file.

query.php - The back end. It takes an AJAX request from the front end, queries the necessary external database APIs, handles sql requests, and returns the compiled response to the front end.

data_handler.js - The front end. It parses user input and sends it as an AJAX request to the back end. Then it parses the query response and displays the results as a network graph.

cytoscape.min.js - an external dependency. Handles all of the work in generating network graphs.

index.html - The front page. It's mostly just a static HTML file, but it runs scripts from data_handler.js and cytoscape.min.js.

----------------------------------------------
Future plans and current flaws

Eventually this will be a public directory. I would like to refactor this using a proper framework before it is made public so I don't get laughed off of the internet. A major bottleneck comes from the very design of the program, which relies on API calls and then uses the results of that call for the next API in the series. Though parallelization could be done with different 'omics types (like a miRNA pipeline and a protein pipeline), currently one slow API can create a log jam for everything else downstream of the pipeline. A solution to this problem is to download everything to a massive database or create some kind of cache system with recent results to increase speed. Another possibility could be to add more sources and then use the fastest source. Other cool things to do in the future include switching to a specialized network graph NoSQL database, integrate accompanying ontologies and molecule info for the results, and include interaction scores, graph analysis metrics, and all of that fancy stuff in published artcles. Also get it published (I can dream...)
