<!DOCTYPE html>
<html>

<head><?php require __DIR__ . '/templates/_favicon.php'; ?>
    <title>Greg 2.5</title>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <LINK rel="stylesheet" type="text/css" href="assets/legacy/css/Classement1.css" />
    <link href="assets/legacy/css/bootstrap.css" rel="stylesheet" />
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.4.1/jquery.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/popper.assets/legacy/js/1.16.0/umd/popper.min.js"></script>
    <script src="https://maxcdn.bootstrapcdn.com/bootstrap/4.4.1/js/bootstrap.min.js"></script>
    <script src="https://ajax.googleapis.com/ajax/libs/angularjs/1.6.9/angular.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.2/css/all.min.css"
        integrity="sha512-HK5fgLBL+xu6dm/Ii3z4xhlSUyZgTT9tuc/hSrtw6uzJOvgRr2a9jyxxT1ely+B+xFAmJKVSTbpM/CuL7qxO8w=="
        crossorigin="anonymous" />

    <script src='https://cdn.plot.ly/plotly-latest.min.js'></script>

</head>

<body>
    <script>

        var urlapplication = window.location.protocol + '//' + window.location.host;

   /*     function montrematchs() {
            self.location = "listematchs.php?id=" + getUrlVars()["id"];
        }
        function montrecompetitions() {
            self.location = "sportif.php?id=" + getUrlVars()["id"];
        }*/




        function getUrlVars() {
            var vars = [], hash;
            var hashes = window.location.href.slice(window.location.href.indexOf('?') + 1).split('&');
            for (var i = 0; i < hashes.length; i++) {
                hash = hashes[i].split('=');
                vars.push(hash[0]);
                vars[hash[0]] = hash[1];
            }
            return vars;

        }


        var app = angular.module('myApp', []);
        var colorway = ['#0000aa', '#00aa00', '#a5e100', '#ffff00', '#d88b00', '#ac3e00', '#880000'];

        app.controller('namesCtrl', function ($scope, $http, $filter) {

                /*  function montrematchs() {
                self.location = "listematchs.php?id="+getUrlVars()["id"];
            }*/
            $scope.montrestats=()=> {
                self.location = "statsarbitre.php?id="+getUrlVars()["id"];
            }
            $scope.montreepreuves=()=> {
                self.location = "arbitre.php?id="+getUrlVars()["id"];
            }


            var url = './services/service.php/statsArbitre?id=' + getUrlVars()["id"];
            $http.get(url)
                .then((response) => {
                   

                    $("#alert").alert('close');
                    $scope.arbitre = response.data;
                   
                    console.log($scope.arbitre );

                  

                    $scope.arbitre.annuelPartie.forEach(o=>{
                        o.autre = o.nbtableau-o.nbfinale-o.nbdemie-o.nbquart;
                    });

                   
                    var annees = $scope.arbitre.annuelEpreuve.map(x => x.annee);

                    $scope.totalEpreuves  = $scope.arbitre.annuelEpreuve.reduce((accu, e) => accu + e.nbindiv+e.nbequipe, 0);
                    var totalEpreuvesEquipes  = $scope.arbitre.annuelEpreuve.reduce((accu, e) => accu + e.nbequipe, 0);
                    var totalEpreuvesIndiv  = $scope.arbitre.annuelEpreuve.reduce((accu, e) => accu + e.nbindiv, 0);

                    var totalEpreuvesSabre  = $scope.arbitre.annuelEpreuve.reduce((accu, e) => accu + e.sabre, 0);
                    var totalEpreuvesEpee  = $scope.arbitre.annuelEpreuve.reduce((accu, e) => accu + e.epee, 0);
                    var totalEpreuvesFleuret  = $scope.arbitre.annuelEpreuve.reduce((accu, e) => accu + e.fleuret, 0);
                    var totalEpreuvesAutre  = $scope.arbitre.annuelEpreuve.reduce((accu, e) => accu + e.autre, 0);
                    
                    data = [{
                        values: [totalEpreuvesIndiv,totalEpreuvesEquipes,],//[top1, top2, top3,top8,top16,top32,top64,autre],
                        labels:["Individuelle","Equipe"],
                        type: 'pie',
                        text: 'Individuelle/Equipe',
                        direction: 'clockwise',
                        sort: false

                    }];

                    layout = {
                        title: 'Répartition des '+$scope.totalEpreuves+' épreuves',
                        colorway: colorway,
                        showlegend: true
                    };
                    Plotly.newPlot('epreuvesPie', data,layout , { responsive: true });


                    data = [{
                        values: [totalEpreuvesEpee,totalEpreuvesFleuret,totalEpreuvesSabre,totalEpreuvesAutre],//[top1, top2, top3,top8,top16,top32,top64,autre],
                        labels:["Epée","Fleuret","Sabre","Autre"],
                        type: 'pie',
                        text: 'Choix des armes',
                        direction: 'clockwise',
                        sort: false

                    }];

                    layout = {
                        title: 'Répartition des '+$scope.totalEpreuves+' épreuves',
                        colorway: colorway,
                        showlegend: true
                    };
                    Plotly.newPlot('epreuvesPieArme', data,layout , { responsive: true });

                    

                    var tracesHistoriqueEpreuves = [];
                    [{label:"Epée",champs:'epee'},{label:"Fleuret",champs:'fleuret'},{label:"Sabre",champs:'sabre'},{label:"Autre",champs:'autre'},].forEach(element=>{
                        tracesHistoriqueEpreuves.push(
                            {
                                x:annees,
                                y:$scope.arbitre.annuelEpreuve.map(x=>x[element.champs]),
                                type:'bar',
                                name:element.label
                            }
                        )

                    });
                    Plotly.newPlot('epreuvesHistoriqueArmes', tracesHistoriqueEpreuves, { barmode: 'group', title: "Epreuves par année",colorway:colorway }, { responsive: true });

                    var tracesHistoriqueEpreuves = [];
                    [{label:"Individuel",champs:'nbindiv'},{label:"Equipe",champs:'nbequipe'},].forEach(element=>{
                        tracesHistoriqueEpreuves.push(
                            {
                                x:annees,
                                y:$scope.arbitre.annuelEpreuve.map(x=>x[element.champs]),
                                type:'bar',
                                name:element.label
                            }
                        )

                    });


                    Plotly.newPlot('epreuvesHistorique', tracesHistoriqueEpreuves, { barmode: 'stack', title: "Epreuves par année",colorway:colorway }, { responsive: true });

                    
                    

                    var tracesHistoriqueParties = [];
                    [{label:"poule",champs:'nbpoule'},{label:"autre",champs:'autre'},{label:"quart",champs:'nbquart'},{label:"demie",champs:'nbdemie'},{label:"finale",champs:'nbfinale'},].forEach(element=>{
                        tracesHistoriqueParties.push(
                            {
                                x:annees,
                                y:$scope.arbitre.annuelPartie.map(x=>x[element.champs]),
                                type:'bar',
                                name:element.label
                            }
                        )

                    });


                    Plotly.newPlot('partiesHistorique', tracesHistoriqueParties, { barmode: 'stack', title: "Matchs par année",colorway:colorway }, { responsive: true });



                    
                    
                    $scope.totalParties  = $scope.arbitre.annuelPartie.reduce((accu, e) => accu + e.nbpoule+e.nbtableau, 0);
                   

                    var totalPartiesPoules  = $scope.arbitre.annuelPartie.reduce((accu, e) => accu + e.nbpoule, 0);
                    var totalPartiesTableau  = $scope.arbitre.annuelPartie.reduce((accu, e) => accu + e.nbtableau, 0);

                    var totalPartiesFinale = $scope.arbitre.annuelPartie.reduce((accu, e) => accu + e.nbfinale, 0);
                    var totalPartiesDemie = $scope.arbitre.annuelPartie.reduce((accu, e) => accu + e.nbdemie, 0);
                    var totalPartiesQuart = $scope.arbitre.annuelPartie.reduce((accu, e) => accu + e.nbquart, 0);
                    var totalPartieAutreTableau = totalPartiesTableau-totalPartiesFinale-totalPartiesDemie-totalPartiesQuart;
                    var data = [{
                        type: "sunburst",
                        labels: ["Matchs", "Poule", "Tableau", "Finales", "Demies", "Quarts", "Autres"],
                        parents: ["", "Matchs", "Matchs", "Tableau", "Tableau", "Tableau", "Tableau"],
                        values:  [$scope.totalParties, totalPartiesPoules, totalPartiesTableau, totalPartiesFinale, totalPartiesDemie, totalPartiesQuart, totalPartieAutreTableau],
                        outsidetextfont: {size: 20, color: "#377eb8"},
                        leaf: {opacity: 0.4},
                        marker: {line: {width: 2}},
                        "branchvalues": 'total'
                    }];

                    var layout = {
                        margin: {l: 0, r: 0, b: 0, t: 0},
                        sunburstcolorway:colorway

                    };


                    Plotly.newPlot('partiesGlobal', data, layout, { responsive: true });




                    /// traitement des armes
                  

                    var sabre = {total:0,tableau:0,poule:0,finale:0,demie:0,quart:0,autre:0};
                    var epee = {total:0,tableau:0,poule:0,finale:0,demie:0,quart:0,autre:0};
                    var fleuret = {total:0,tableau:0,poule:0,finale:0,demie:0,quart:0,autre:0};
                    var autre = {total:0,tableau:0,poule:0,finale:0,demie:0,quart:0,autre:0};

                    $scope.arbitre.annuelPartieArmes.forEach(o=>{
                        var current = null;
                        switch (o.arme) {
                            case 1:
                                current=epee;
                                break;
                            case 2:
                                current=fleuret;
                                break;
                            case 3:
                                current=sabre;
                                break;
                            default:
                                current=autre;
                                break;
                        };
                        if (current!=null) {
                            
                            current.total += o.nbpoule+o.nbtableau;
                            current.tableau += o.nbtableau;
                            current.poule += o.nbpoule;
                            current.finale += o.nbfinale;
                            current.demie += o.nbdemie;
                            current.quart += o.nbquart;
                            current.autre = current.tableau - current.finale- current.demie-current.quart;
                        }
                    });


                    var data = [{
                        type: "sunburst",
                        ids: ["Matchs", 
                            "Epée","Tableau épée", "finale épée", "demies épée", "quarts épée", "autres épée", "Poule épée",
                            "Fleuret","Tableau fleuret", "finale fleuret", "demies fleuret", "quarts fleuret", "autres fleuret", "Poule fleuret",
                            "Sabre","Tableau sabre", "finale sabre", "demies sabre", "quarts sabre", "autres sabre", "Poule sabre",
                            "Autre","Tableau autre", "finale autre", "demies autre" , "quarts autre", "autres autre", "Poule autre",
                        ],
                        parents: ["", 
                            "Matchs", "Epée", "Tableau épée", "Tableau épée", "Tableau épée","Tableau épée","Epée",
                            "Matchs", "Fleuret", "Tableau fleuret", "Tableau fleuret", "Tableau fleuret","Tableau fleuret","Fleuret",
                            "Matchs", "Sabre", "Tableau sabre", "Tableau sabre", "Tableau sabre","Tableau sabre","Sabre",
                            "Matchs", "Autre", "Tableau autre", "Tableau autre", "Tableau autre","Tableau autre","Autre",
                        ],
                        labels: ["Matchs", 
                            "Epée","Tableau", "finale", "demies", "quarts", "autres", "Poule",
                            "Fleuret","Tableau", "finale", "demies", "quarts", "autres", "Poule",
                            "Sabre","Tableau", "finale", "demies", "quarts", "autres", "Poule",
                            "Autre","Tableau", "finale", "demies" , "quarts", "autres", "Poule",
                        ],
                        values:  [$scope.totalParties,
                            epee.total, epee.tableau, epee.finale, epee.demie, epee.quart, epee.autre,epee.poule,
                            fleuret.total, fleuret.tableau, fleuret.finale, fleuret.demie, fleuret.quart, fleuret.autre,fleuret.poule,
                            sabre.total, sabre.tableau, sabre.finale, sabre.demie, sabre.quart, sabre.autre,sabre.poule,
                            autre.total, autre.tableau, autre.finale, autre.demie, autre.quart, autre.autre,autre.poule,
                        ],
                        outsidetextfont: {size: 20, color: "#377eb8"},
                        leaf: {opacity: 0.4},
                        marker: {line: {width: 2}},
                        "branchvalues": 'total'
                    }];

                    var layout = {
                        margin: {l: 0, r: 0, b: 0, t: 0},
                        sunburstcolorway:colorway

                    };


                    Plotly.newPlot('partiesGlobalArme', data, layout, { responsive: true });



                    $scope.traceDimention1Epreuve("niveau","répartition épreuves par niveu");
                    $scope.traceDimention1Epreuve("arme","répartition épreuves par armes");
                    $scope.traceDimention1Epreuve("categorie","répartition épreuves par catégorie");
                    $scope.traceDimention1Epreuve("genre","répartition épreuves par genre");
                    $scope.traceDimention2Epreuve("annee","arme","répartition épreuves par arme");
                    $scope.traceDimention2Epreuve("annee","niveau","répartition épreuves par niveau");
                    $scope.traceDimention2Epreuve("arme","niveau","répartition épreuves par niveau");
                    $scope.traceDimention2Epreuve("annee","genre","répartition épreuves par genre");
                    $("#contenu").collapse();

                },
                    (erreur) => {
                        console.log(erreur);
                    }

                );


            $scope.reverse = true;
            $scope.sortKey = 'date';
            $scope.sort = function (keyname) {

                $scope.sortKey = keyname;   //set the sortKey to the param passed
                $scope.reverse = !$scope.reverse; //if true make it false and vice versa
            }

            

            $scope.traceDimention1Epreuve = (dimention1,libelle) => {
                var listeDimention1 = $scope.arbitre.epreuves.map(x => { return { 'valeur': x[dimention1] } })
                    .filter((value, index, self) => self.findIndex(o => o.valeur == value.valeur) == index).sort((a, b) => a.valeur.toString().localeCompare(b.valeur.toString()));

                var data = [];
                listeDimention1.forEach(dim => {
                    let obj = {
                        libelle: dim.valeur,
                        valeur: $scope.arbitre.epreuves.filter(o => o[dimention1] == dim.valeur).length
                    };
                    data.push(obj);
                });
                

                var piecontent = document.createElement("div");
                piecontent.classList.add("col-md-6");
                var pie = document.createElement("div");
                piecontent.appendChild(pie);
                var dynamique = document.getElementById("dynamique");
                dynamique.appendChild(piecontent);

                var elements = [{
                    values: data.map(x=>x.valeur),
                    labels: listeDimention1.map(x=>x.valeur),
                    type: 'pie',
                    text: dimention1,
                    direction: 'clockwise',
                    sort: false

                }];

                layout = {
                    title: libelle,
                    colorway: colorway,
                    showlegend: true
                };
                console.log("traceDimention1Epreuve", dimention1, elements);
                Plotly.newPlot(pie, elements, layout, { responsive: true });

            }


            $scope.traceDimention2Epreuve = (dimention1,dimention2,libelle) => {
                var listeDimention1 = $scope.arbitre.epreuves.map(x => { return { 'valeur': x[dimention1] } })
                    .filter((value, index, self) => self.findIndex(o => o.valeur == value.valeur) == index).sort((a, b) => a.valeur.toString().localeCompare(b.valeur.toString()));

                var listeDimention2 = $scope.arbitre.epreuves.map(x => { return { 'valeur': x[dimention2] } })
                    .filter((value, index, self) => self.findIndex(o => o.valeur == value.valeur) == index).sort((a, b) => a.valeur.toString().localeCompare(b.valeur.toString()));
                

                var data = [];
                listeDimention1.forEach(dim1 => {
                    listeDimention2.forEach(dim2=>{
                        let obj = {
                            dim1: dim1.valeur,
                            dim2: dim2.valeur,
                            valeur: $scope.arbitre.epreuves.filter(o => o[dimention1] == dim1.valeur && o[dimention2] == dim2.valeur).length
                        };
                        data.push(obj);
                    });
                });


                    var traces2D = [];
                    listeDimention2.forEach(dim2=>{
                        traces2D.push(
                            {
                                x:listeDimention1.map(x=>x.valeur),
                                y:data.filter(o=>o.dim2==dim2.valeur).map(x=>x.valeur),
                                type:'bar',
                                name:dim2.valeur
                            }
                        )

                    });


                   


               
                

                var piecontent = document.createElement("div");
                piecontent.classList.add("col-md-6");
                
                var pie = document.createElement("div");
                piecontent.appendChild(pie);
                var dynamique = document.getElementById("dynamique");
                dynamique.appendChild(piecontent);

               
                layout = {
                    title: libelle,
                    colorway: colorway,
                    showlegend: true,
                    barmode: 'group'
                };
                console.log("traceDimention2Epreuve", traces2D);
               
                Plotly.newPlot(pie, traces2D, layout, { responsive: true });


            }

        });



    </script>



    <form ng-app="myApp" ng-controller="namesCtrl" name="myForm">


        <?php require __DIR__ . '/templates/_site_navbar.php'; ?>
        <div class="col-md-12">
            <h3>{{arbitre.prenom}} {{arbitre.nom}}</h3>
            <legend>a arbitré <a ng-click="montreepreuves()" class="card-link" title="voir les épreuves">{{totalEpreuves}} épreuves</a> et {{totalParties}} matchs</legend>
        </div>

        
        <div class="col-md-6">
            <div id="epreuvesPieArme"></div>
        </div>
        <div class="col-md-6">
            <div id="epreuvesPie"></div>
        </div>
        <div class="row"></div>
        <div class="col-md-6">
            <div id="epreuvesHistoriqueArmes"></div>
        </div>
        <div class="col-md-6">
            <div id="epreuvesHistorique"></div>
        </div>
        <div class="col-md-12">
            <div id="partiesHistorique"></div>
        </div>

        <div class="col-md-12">
            <div id="partiesGlobal"></div>
        </div>
        <div class="col-md-12">
            <div id="partiesGlobalArme"></div>
        </div>
        
        <div class="row"></div>
        <div id="dynamique">

        </div>


    </form>


</body>

</html>