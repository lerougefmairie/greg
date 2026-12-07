<!DOCTYPE html>
<html>

<head><?php require __DIR__ . '/templates/_favicon.php'; ?>
    <meta charset="utf-8" />
    <title>Greg 2.5</title>
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <LINK rel="stylesheet" type="text/css" href="assets/legacy/css/Classement1.css" />
    <link href="assets/legacy/css/bootstrap.css" rel="stylesheet" />

  

</head>

<body>
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.4.1/jquery.min.js"></script>
    <script src="https://maxcdn.bootstrapcdn.com/bootstrap/4.4.1/js/bootstrap.min.js"></script>
    <script src="https://ajax.googleapis.com/ajax/libs/angularjs/1.6.9/angular.min.js"></script>
    <script src="https://kit.fontawesome.com/a076d05399.js"></script>
    <link rel="stylesheet" href="https://kendo.cdn.telerik.com/2021.1.330/styles/kendo.common.min.css" />
    <link rel="stylesheet" href="https://kendo.cdn.telerik.com/2021.1.330/styles/kendo.bootstrap.min.css" />
    <script src="https://kendo.cdn.telerik.com/2021.1.330/js/kendo.all.min.js"></script>
    <script src="https://kendo.cdn.telerik.com/2021.1.330/js/cultures/kendo.culture.fr-FR.min.js"></script>
    <script src="https://kendo.cdn.telerik.com/2021.1.330/js/messages/kendo.messages.fr-FR.min.js"></script>
    <form ng-app="myApp" ng-controller="namesCtrl" name="myForm">

        <?php require __DIR__ . '/templates/_site_navbar.php'; ?>


        <div class="col-md-12">
            <div class="panel panel-primary">
                <div class="panel-heading">
                    <h6 class="panel-title">{{sportif.prenom}} {{sportif.nom}}</h6>
                </div>
                <div class="panel-body">

                    <span ng-repeat="element in sportif.clubs track by $index">{{element}},&nbsp;</span>
                    </h6>
                    <p class="card-text"><b>{{sportif.naissance | date:"yyyy"}}</b></p>
                </div>
                <div class="panel-footer">
                    <a href="javascript:montrecompetitions()" class="card-link">Voir les compétitions</a>&nbsp; / &nbsp;
                    <a href="javascript:montrestats()" class="card-link">Voir les stats</a>
                </div>
                <div id="contenu" class="collapse">
                    <div id="grid"></div>

                </div>
                <div class="panel-footer">
                    <label>Adversaires</label>
                </div>
                <div id="contenuAdversaires" class="collapse">
                    <div id="gridAdversaires"></div>

                </div>
            </div>
        </div>




    </form>

    <script>

        function montrecompetitions() {
            self.location = "sportif.php?id=" + getUrlVars()["id"];
        }
        function montrestats() {
            self.location = "stats.php?id=" + getUrlVars()["id"];
        }

        var urlapplication = window.location.protocol + '//' + window.location.host;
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




        app.controller('namesCtrl', function ($scope, $http, $filter) {
            var url = './services/service.php/matchs?id=' + getUrlVars()["id"];


            var dataSource = new kendo.data.DataSource({
                ///data: $scope.campagnes,
                pageSize: 50,
                schema: {
                    model: {
                        id: "id"
                    }
                },
                sort:  [
                    { field: "date", dir: "desc" },
                    { field: "id", dir: "desc" }
                ]

            });
           $("#grid").kendoGrid(
                {
                    sortable: true,
                    pageable: {
                        alwaysVisible: true,
                        pageSizes: [50, 100, "all"],

                    },
                    filterable: false,
                    toolbar: [
                       
                        { name: "search", text: "recherche rapide" },
                        
                    ],

                    detailTemplate: (data) => {
                        let adversaire = adversaires.find(o=>o.id==data.tireur);
                        
                        
                        let res = '<span>aucune informations</span>';
                        if (adversaire!=null) {
                            res = '<span>bilan face à '+adversaire.prenom+' '+adversaire.nom+'</span><br/>';
                            res +="Victoires:"+ adversaire.victoires+" Défaites:"+adversaire.defaites;
                        }
                        
                        return res;
                    },


                     columns: [
                        
                        {
                            attributes: { style: "font-size: smaller" }, footerAttributes: { style: "font-size: smaller" }, headerAttributes: { style: "font-size: smaller" },
                            field: "date", title: 'date', width: 75,
                            template:(a)=>{
                                let d = a.date.toString().slice(0, 10).split('-');
                                return d[2] + '/' + d[1] + '/' + d[0];
                            },
                           
                            sortable: {
                               compare: (a, b)=> {
                                    let d = a.date.toString().slice(0, 10).split('-');
                                    let v1 = d[0] + '/' + d[1] + '/' + d[2] + '_' + a.id.toLocaleString('en-US', {minimumIntegerDigits: 9,useGrouping: false});
                                    d = b.date.toString().slice(0, 10).split('-');
                                    let v2 = d[0] + '/' + d[1] + '/' + d[2] + '_' + b.id.toLocaleString('en-US', {minimumIntegerDigits: 9,useGrouping: false});
                                    return v1.localeCompare(v2);
                               },
                               initialDirection: "desc"
                            }
                            
                            
                        },
                        {
                            attributes: { style: "font-size: smaller" }, footerAttributes: { style: "font-size: smaller" }, headerAttributes: { style: "font-size: smaller" },
                            field: "nom", title: 'adversaire', width: 250,
                            template: (data) => {
                                return "<a href=\"sportif.php?id=" + data.tireur + "\"  title=\"" + data.prenom + " " + data.nom + "\">" + data.prenom + " " + data.nom + "</a>";
                            },
                            
                        },
                        {
                            attributes: { style: "font-size: smaller" }, footerAttributes: { style: "font-size: smaller" }, headerAttributes: { style: "font-size: smaller" },
                            field: "statut", title: 'statut', width: 75,
                            
                        },
                        {
                            attributes: { style: "font-size: smaller" }, footerAttributes: { style: "font-size: smaller" }, headerAttributes: { style: "font-size: smaller" },
                            field: "score1", title: 'score 1', width: 75,
                            
                        },
                         {
                            attributes: { style: "font-size: smaller" }, footerAttributes: { style: "font-size: smaller" }, headerAttributes: { style: "font-size: smaller" },
                            field: "score2", title: 'score2', width: 75,
                            
                        },
                        {
                            attributes: { style: "font-size: smaller" }, footerAttributes: { style: "font-size: smaller" }, headerAttributes: { style: "font-size: smaller" },
                            field: "epreuve", title: 'epreuve',
                            template: (data) => {
                                return "<a href=\"index.php?epreuve=" + data.epreuve + "\"  title=\"" + data.libelle + " " + data.lieu + "\">" + data.libelle + " " + data.lieu + "</a>";
                            },
                            
                        },
                    ]
                }

            );
            grid = $("#grid").data("kendoGrid");
            grid.setDataSource(dataSource);



            
          
            $http.get(url)
                .then(function (response) {

                    console.log(response);
                    $("#alert").alert('close');
                    $scope.sportif = response.data;
                   /* var d = $scope.sportif.naissance.slice(0, 10).split('-');
                    $scope.sportif.naissance = d[2] + '/' + d[1] + '/' + d[0];*/$filter
                    $scope.sportif.naissance = new Date($scope.sportif.naissance);

                    computeAdversaires();
                  
                    grid.dataSource.data($scope.sportif.parties);
                    gridAdversaires.dataSource.data(adversaires);
                    

                    $("#contenu").collapse();
                    $("#contenuAdversaires").collapse();

                });

            var adversaires = [];
            var computeAdversaires = () => {
                $scope.sportif.parties.forEach(element => {
                    adversaire = adversaires.find(o => o.id == element.tireur);
                    if (adversaire == null) {
                        adversaire = { id: element.tireur, nom: element.nom, prenom: element.prenom, victoires: 0, defaites: 0,total:0 };
                        adversaires.push(adversaire);
                    }
                    if (element.statut == "D") {
                        adversaire.defaites++;
                    } else {
                        adversaire.victoires++;
                    }
                    adversaire.total++;
                });
            }

            $scope.reverse = true;
            $scope.sortKey = 'date';
            $scope.sort = function (keyname) {

                $scope.sortKey = keyname;   //set the sortKey to the param passed
                $scope.reverse = !$scope.reverse; //if true make it false and vice versa
            }

            var dataSourceAdversaires = new kendo.data.DataSource({
                ///data: $scope.campagnes,
                pageSize: 50,
                schema: {
                    model: {
                        id: "id"
                    }
                },
                sort:  [
                    { field: "total", dir: "desc" },
                    { field: "nom", dir: "desc" }
                ]

            });
           $("#gridAdversaires").kendoGrid(
                {
                    sortable: true,
                    pageable: {
                        alwaysVisible: true,
                        pageSizes: [50, 100, "all"],

                    },
                    filterable: false,
                    toolbar: [
                        
                        { name: "search", text: "recherche rapide" },
                        
                    ],

                    detailTemplate: (data) => {
                        let parties = $scope.sportif.parties.filter(o=>o.tireur==data.id).sort((a,b)=>b.date.localeCompare(a.date));
                  /*      let res="<ul>";
                        parties.forEach(o => {
                            var d = o.date.slice(0, 10).split('-');
                            res+="<li>"+ d[2] + '/' + d[1] + '/' + d[0]+" "+o.statut+" "+o.score1+"/"+o.score2+" "+"<a href=\"index.php?epreuve=" + o.epreuve + "\"  title=\"" + o.libelle + " " + o.lieu + "\">" + o.libelle + " " + o.lieu + "</a>"+"</li>";
                        });
                        res+="</ul>";*/
                       let res = '<table class="table table-bordered table-condensed">';
                        res += '<thead><tr  style="font-size: smaller">';
                        res += '<th width="20%">Date</th>';
                        res += '<th  width="10%">Statut</th>';
                        res += '<th  width="15%">Score</th>';
                        res += '<th>Epreuve</th>';
                        
                       
                        res += '</thead> ';
                        res += '<tbody>';
                        parties.forEach(o => {

                            res += '<tr style="font-size: smaller">';
                            res += "<td>" + o.date + "</td>";
                            res += "<td>" + o.statut + "</td>";
                            res += "<td>" + o.score1+ '-'+o.score2 + "</td>";
                            res += "<td>" + "<a href=\"index.php?epreuve=" + o.epreuve + "\"  title=\"" + o.libelle + " " + o.lieu + "\">" + o.libelle + " " + o.lieu + "</a>" + "</td>";
                            res += "</tr>"
                        });
                        res += '</tbody>';
                        res += '</table>';



                        return res;
                       
                        
                        
                    },


                     columns: [
                        
                        
                        {
                            attributes: { style: "font-size: smaller" }, footerAttributes: { style: "font-size: smaller" }, headerAttributes: { style: "font-size: smaller" },
                            field: "nom", title: 'adversaire', width: 250,
                            template: (data) => {
                                return "<a href=\"sportif.php?id=" + data.id + "\"  title=\"" + data.prenom + " " + data.nom + "\">" + data.prenom + " " + data.nom + "</a>";
                            },
                            
                        },
                        {
                            attributes: { style: "font-size: smaller" }, footerAttributes: { style: "font-size: smaller" }, headerAttributes: { style: "font-size: smaller" },
                            field: "total", title: 'total', width: 75,
                            
                        },
                        {
                            attributes: { style: "font-size: smaller" }, footerAttributes: { style: "font-size: smaller" }, headerAttributes: { style: "font-size: smaller" },
                            field: "victoires", title: 'victoires', width: 75,
                            
                        },
                         {
                            attributes: { style: "font-size: smaller" }, footerAttributes: { style: "font-size: smaller" }, headerAttributes: { style: "font-size: smaller" },
                            field: "defaites", title: 'defaites', width: 75,
                            
                        }
                    ]
                }

            );
            gridAdversaires = $("#gridAdversaires").data("kendoGrid");
            gridAdversaires.setDataSource(dataSourceAdversaires);

        });



    </script>
</body>

</html>