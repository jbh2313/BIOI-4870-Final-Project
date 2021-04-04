# BIOI-4870-Final-Project
This project is kind of a mess as of right now. All of these files are also able to be run on a browser in their respective directories in the "finalproject" folder on Odin. A brief description of the important files included:

db.sql - Database initiation script. Run by display.php

display.php - This file is the main backend. It queries DGIdb for drug-associated genes, then STRINGdb for protein-protein interactions between those genes. It stores these molecules via SQL with mysqli.

query.php - Currently able to respond to AJAX calls from index.html. Will eventually be merged with display.php whenever the server logic is finalized.

index.html - The front page. Makes AJAX call to backend and will soon be able to render the returned data in a network graph.

form-handler.js (Name will change at some point) - Handles form stuff and AJAX calls to server.


----------------------------------------------
Future plans and current flaws

Eventually this will be a public directory. I would like to refactor this using a proper framework before it is made public so I don't get laughed off of the internet. A major bottleneck comes from the very design of the program, which relies on API calls and then uses the results of that call for the next API in the series. Though parallelization could be done with different 'omics types (like a miRNA pipeline and a protein pipeline), currently one slow API can create a log jam for everything else downstream of the pipeline. A solution to this problem is to download everything to a massive database or create some kind of cache system with recent results to increase speed. Other cool things to do in the future include switching to a specialized network graph NoSQL database, integrate accompanying ontologies and molecule info for the results, and include interaction scores, graph analysis metrics, and all of that fancy stuff in published artcles. Also get it published (I can dream...)
