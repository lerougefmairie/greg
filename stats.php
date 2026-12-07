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

        function montrematchs() {
            self.location = "listematchs.php?id=" + getUrlVars()["id"];
        }
        function montrecompetitions() {
            self.location = "sportif.php?id=" + getUrlVars()["id"];
        }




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
            var url = './services/service.php/stats?id=' + getUrlVars()["id"];
            $http.get(url)
                .then((response) => {
                    
                    $("#alert").alert('close');
                    $scope.sportif = response.data;
                    console.log($scope.sportif);
                    try {
                       // var d = $scope.sportif.naissance.slice(0, 10).split('-');
                        //$scope.sportif.naissance = d[2] + '/' + d[1] + '/' + d[0];

                        $scope.sportif.naissance = new Date($scope.sportif.naissance);

                    } catch (e) {
                        console.log(e);
                        console.log($scope.sportif);
                    }

                    var elements = [{ champs: 'Top1', label: 'Victoires' }, { champs: 'Top2', label: 'Finales' }, { champs: 'Top3', label: 'Demies' }, { champs: 'Top8', label: 'T8' },
                    { champs: 'Top16', label: 'T16' }, { champs: 'Top32', label: 'T32' }, { champs: 'autre', label: 'Autres' }

                    ]


                    var colorway = ['#0000aa', '#00aa00', '#a5e100', '#ffff00', '#d88b00', '#ac3e00', '#880000']


                    var annees = $scope.sportif.annuelTop.map(x => x.annee);

                    var totalvictoires = $scope.sportif.annuelVD.reduce((accu, e) => accu + e.victoires, 0);
                    var totaldreafaites = $scope.sportif.annuelVD.reduce((accu, e) => accu + e.defaites, 0);;
                    

                    var totalvictoires1 = $scope.sportif.annuelVD1.reduce((accu, e) => accu + e.victoires, 0);
                    var totaldreafaites1 = $scope.sportif.annuelVD1.reduce((accu, e) => accu + e.defaites, 0);;


                    var totalvictoires15 = $scope.sportif.annuelVD15.reduce((accu, e) => accu + e.victoires, 0);
                    var totaldreafaites15 = $scope.sportif.annuelVD15.reduce((accu, e) => accu + e.defaites, 0);;

                    var data = [{
                        values: elements.map(e => $scope.sportif.annuelTop.reduce((accu, ele) => accu + ele[e.champs], 0)),//[top1, top2, top3,top8,top16,top32,top64,autre],
                        labels: elements.map(e => e.label),
                        type: 'pie',
                        text: 'Places',
                        direction: 'clockwise',
                        sort: false

                    }];

                    var layout = {
                        title: 'Résultats en compétitions individuelles',
                        //colorway : ['#182844', '#1e355c', '#274475', '#305491', '#3b65ad', '#4475c9', '#79a4ed'],
                        colorway: colorway,
                        showlegend: true
                    };

                    Plotly.newPlot('piechart', data, layout, { responsive: true });


                    var tracesHistorique = [];
                    elements.forEach(element=>{
                        tracesHistorique.push(
                            {
                                x:annees,
                                y:$scope.sportif.annuelTop.map(x=>x[element.champs]),
                                type:'bar',
                                name:element.label
                            }
                        )

                    });


                    Plotly.newPlot('barchart_history', tracesHistorique, { barmode: 'stack', title: "Résultats en compétitions individuelles",colorway:colorway }, { responsive: true });


                    var trace1 = {
                        x: $scope.sportif.annuelVD.map(e => e.annee),
                        y: $scope.sportif.annuelVD.map(e => e.victoires),
                        name: 'Victoires',
                        type: 'bar',
                        marker: {
                            color: 'rgb(0,0,255)'
                        }
                    };

                    var trace2 = {
                        x: $scope.sportif.annuelVD.map(e => e.annee),
                        y: $scope.sportif.annuelVD.map(e => e.defaites),
                        name: 'Défaites',
                        type: 'bar',
                        marker: {
                            color: 'rgb(255,0,0)'
                        }
                    };

                   


                    Plotly.newPlot('barchart_material', [trace1, trace2], { barmode: 'group', title: "Victoires/Défaites" }, { responsive: true });

                  
                  

                    data = [{
                        values: [totalvictoires,totaldreafaites],//[top1, top2, top3,top8,top16,top32,top64,autre],
                        labels:["victoires","défaites"],
                        type: 'pie',
                        text: 'Victoires/Défaites',
                        direction: 'clockwise',
                        sort: false

                    }];

                    layout = {
                        title: 'Résultats en compétitions individuelles',
                        //colorway : ['#182844', '#1e355c', '#274475', '#305491', '#3b65ad', '#4475c9', '#79a4ed'],
                        colorway: ["#0000FF","#FF0000"],
                        showlegend: true
                    };



                    Plotly.newPlot('piechart_VD', data,layout , { responsive: true });






                    var traceV1t = {
                        x: $scope.sportif.annuelVD1.map(e => e.annee),
                        y: $scope.sportif.annuelVD1.map(e => e.victoires),
                        name: 'Victoires',
                        type: 'bar',
                        marker: {
                            color: 'rgb(0,0,255)'
                        }
                    };
                    var traceD1t = {
                        x: $scope.sportif.annuelVD1.map(e => e.annee),
                        y: $scope.sportif.annuelVD1.map(e => e.defaites),
                        name: 'Défaites',
                        type: 'bar',
                        marker: {
                            color: 'rgb(255,0,0)'
                        }
                    };

                    Plotly.newPlot('barchart_material1t', [traceV1t, traceD1t], { barmode: 'group', title: "Victoires/Défaites d'une touche" }, { responsive: true });


                    data = [{
                        values: [totalvictoires1,totaldreafaites1],//[top1, top2, top3,top8,top16,top32,top64,autre],
                        labels:["victoires","défaites"],
                        type: 'pie',
                        text: 'Victoires/Défaites d\'une touche',
                        direction: 'clockwise',
                        sort: false

                    }];

                    layout = {
                        title: 'Victoires/Défaites d\'une touche',
                        //colorway : ['#182844', '#1e355c', '#274475', '#305491', '#3b65ad', '#4475c9', '#79a4ed'],
                        colorway: ["#0000FF","#FF0000"],
                        showlegend: true
                    };



                    Plotly.newPlot('piechart_VD1', data,layout , { responsive: true });



                    var traceV15t = {
                        x: $scope.sportif.annuelVD15.map(e => e.annee),
                        y: $scope.sportif.annuelVD15.map(e => e.victoires),
                        name: 'Victoires',
                        type: 'bar',
                        marker: {
                            color: 'rgb(0,0,255)'
                        }
                    };
                    var traceD15t = {
                        x: $scope.sportif.annuelVD15.map(e => e.annee),
                        y: $scope.sportif.annuelVD15.map(e => e.defaites),
                        name: 'Défaites',
                        type: 'bar',
                        marker: {
                            color: 'rgb(255,0,0)'
                        }
                    };

                    Plotly.newPlot('barchart_material15t', [traceV15t, traceD15t], { barmode: 'group', title: "Victoires/Défaites 15/14 (ça fait mal)" }, { responsive: true });



                    data = [{
                        values: [totalvictoires15,totaldreafaites15],//[top1, top2, top3,top8,top16,top32,top64,autre],
                        labels:["victoires","défaites"],
                        type: 'pie',
                        text: 'Victoires/Défaites 15/14',
                        direction: 'clockwise',
                        sort: false

                    }];

                    layout = {
                        title: 'Victoires/Défaites 15/14',
                        //colorway : ['#182844', '#1e355c', '#274475', '#305491', '#3b65ad', '#4475c9', '#79a4ed'],
                        colorway: ["#0000FF","#FF0000"],
                        showlegend: true
                    };



                    Plotly.newPlot('piechart_VD15', data,layout , { responsive: true });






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


        });



    </script>



    <form ng-app="myApp" ng-controller="namesCtrl" name="myForm">


        <?php require __DIR__ . '/templates/_site_navbar.php'; ?>

        <div class="col-md-12">
            <div class="panel panel-primary">
                <div class="panel-heading">
                    <h6 class="panel-title">{{sportif.prenom}} {{sportif.nom}}</h6>
                </div>
                <div class="panel-body">

                    <span ng-repeat="element in sportif.clubs track by $index">{{element}},&nbsp;</span>
                    <br />
                    <b>{{sportif.naissance | date:"yyyy"}}</b>
                </div>
                <div class="panel-footer">
                    <a href="javascript:montrecompetitions()" class="card-link">Voir les compétitions</a>&nbsp; / &nbsp;
                    <a href="javascript:montrematchs()" class="card-link">Voir les matchs</a>
                </div>
                <div class="panel-body">
                    <div id="piechart"></div>
                    <div id="barchart_history"></div>
                    <div id="barchart_material"></div>
                    <div id="piechart_VD"></div>
                    <div id="barchart_material1t"></div>
                    <div id="piechart_VD1"></div>
                    <div id="barchart_material15t"></div>
                    <div id="piechart_VD15"></div>
                </div>
            </div>
        </div>
    </form>


</body>

</html>