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
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.2/css/all.min.css" integrity="sha512-HK5fgLBL+xu6dm/Ii3z4xhlSUyZgTT9tuc/hSrtw6uzJOvgRr2a9jyxxT1ely+B+xFAmJKVSTbpM/CuL7qxO8w==" crossorigin="anonymous" />
    
    <script type="text/javascript" src="https://www.gstatic.com/charts/loader.js"></script>

</head>
<body>

    <script>

        google.charts.load('current', {'packages':['corechart']});
            var urlapplication = window.location.protocol + '//' + window.location.host;
    
            function montrematchs() {
                self.location = "listematchs.php?id="+getUrlVars()["id"];
            }
            function montrecompetitions() {
                self.location = "sportif.php?id="+getUrlVars()["id"];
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
    
    
            app.controller('namesCtrl', function ($scope, $http,$filter) {
                var url = './services/service.php/stats?id='+getUrlVars()["id"];
                    $http.get(url)
                        .then(function (response) {
    
    
                            $("#alert").alert('close');
                            $scope.sportif = response.data;
                            var d = $scope.sportif.naissance.slice(0, 10).split('-');
                                $scope.sportif.naissance = d[2] + '/' + d[1] + '/' + d[0];
    
    
    
                                var top1=$scope.sportif.annuelTop.reduce((accu,ele)=>accu+ele.Top1,0);
                        var top2=$scope.sportif.annuelTop.reduce((accu,ele)=>accu+ele.Top2,0);
                        var top3=$scope.sportif.annuelTop.reduce((accu,ele)=>accu+ele.Top3,0);
                        var top8=$scope.sportif.annuelTop.reduce((accu,ele)=>accu+ele.Top8,0);
                        var top16=$scope.sportif.annuelTop.reduce((accu,ele)=>accu+ele.Top16,0);
                        var top32=$scope.sportif.annuelTop.reduce((accu,ele)=>accu+ele.Top32,0);
                        //var top64=$scope.sportif.annuelTop.reduce((accu,ele)=>accu+ele.Top64,0);
                        var autre=$scope.sportif.annuelTop.reduce((accu,ele)=>accu+ele.autre,0);
                            
    
                            var vals = google.visualization.arrayToDataTable([
                                ['Tops ', 'nombre de classement'],
                                ['Vainqueur',     top1],
                                ['Finaliste',      top2],
                                ['Demie',      top3],
                                ['T8', top8],
                                ['T16',    top16],
                                ['T32',    top32],
                                ['Autres',    autre]
                            ]);
                            
                            var options = {
                                title: 'Résultats en compétitions individuelles',
                                height:300
                            };
                            var chart = new google.visualization.PieChart(document.getElementById('piechart'));
                            chart.draw(vals, options);
                            
    
    
                            var tab = new Array();
                            tab.push(['Anneés','Victoires','Défaites']);
                            totalvictoires=0;
                            totaldreafaites=0;
                            for (i=0;i<$scope.sportif.annuelVD.length;i++) {
                                tab.push([$scope.sportif.annuelVD[i].annee.toString(),$scope.sportif.annuelVD[i].victoires,$scope.sportif.annuelVD[i].defaites ]);
                                totalvictoires+=$scope.sportif.annuelVD[i].victoires;
                                totaldreafaites+=$scope.sportif.annuelVD[i].defaites;
                            }
    
                            var vals2 = google.visualization.arrayToDataTable(tab);
                            var options2 = {
                                chart: {
                                    title: 'Victoires/Défaites',
                                    subtitle: 'Compétitions individuelles',
                                },
                                bars: 'vertical',
                                height:300
                            };
    
                           
    
                            var chart2  =  new google.visualization.ColumnChart(document.getElementById('barchart_material'));
    
                            chart2.draw(vals2, options2);
    
    
    
                            var options3 = {
                                chart: {
                                    title: 'Victoires/Défaites',
                                    subtitle: 'Compétitions individuelles',
                                },
                                bars: 'vertical',
                                isStacked: true,
                                height:300
                                
                                 // Required for Material Bar Charts.
                            };
    
    
                            var chart3  = new google.visualization.ColumnChart(document.getElementById('barchart_material2'));
    
                            chart3.draw(vals2, options3);
    
                            $("#contenu").collapse();
                            
                        });
               
    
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
                    <h6 class="panel-title">{{sportif.prenom}} {{sportif.nom}}</h6></div>
                <div class="panel-body">
                
                        <span ng-repeat="element in sportif.clubs track by $index">{{element}},&nbsp;</span>
                    <br/>
                    <b>{{sportif.naissance}}</b>
                    </div>
                <div class="panel-footer">
                    <a href="javascript:montrecompetitions()" class="card-link">Voir les compétitions</a>&nbsp; / &nbsp;
                    <a href="javascript:montrematchs()" class="card-link">Voir les matchs</a>
                </div>
                <div class="panel-body">
                    <div id="piechart"></div>
                    <div id="barchart_material"></div>
                    <div id="barchart_material2"></div>
                </div>
            </div>
        </div>
        
      
    </form>

    
</body>
</html>