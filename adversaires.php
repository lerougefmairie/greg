<!DOCTYPE html>
<html>
<head><?php require __DIR__ . '/templates/_favicon.php'; ?>
    <meta charset="utf-8" />
    <title>Greg 2.5</title>
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <LINK rel="stylesheet" type="text/css" href="assets/legacy/css/Classement1.css" />
    <link href="assets/legacy/css/bootstrap.css" rel="stylesheet" />

    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.4.1/jquery.min.js"></script>
    <script src="https://maxcdn.bootstrapcdn.com/bootstrap/4.4.1/js/bootstrap.min.js"></script>
    <script src="https://ajax.googleapis.com/ajax/libs/angularjs/1.6.9/angular.min.js"></script>
    <script src="https://kit.fontawesome.com/a076d05399.js"></script>
    <script src="https://cdn.datatables.net/1.10.20/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.10.20/js/dataTables.bootstrap.min.js"></script>

</head>
<body>
    <form ng-app="myApp" ng-controller="namesCtrl" name="myForm">

<?php require __DIR__ . '/templates/_site_navbar.php'; ?>

        
        <div class="col-md-12">
            <div class="panel panel-primary">
                <div class="panel-heading">
                    <h6 class="panel-title">{{sportif.prenom}} {{sportif.nom}}</h6></div>
                <div class="panel-body">
               
                        <span ng-repeat="element in sportif.clubs track by $index">{{element}},&nbsp;</span>
                    </h6>
                    <p class="card-text"><b>{{sportif.naissance}}</b></p></div>
                    <div class="panel-footer">
                    <a href="javascript:montrecompetitions()" class="card-link">Voir les compétitions</a>&nbsp; / &nbsp;
                    <a href="javascript:montrestats()" class="card-link">Voir les stats</a>
                </div>
                <div id="contenu" class="collapse">      
                    <table id="tablesportif" class="table table-striped table-bordered" style="width: 100%;">
                            <thead>
                            <tr>
                            <th style="width: 1%"></th>
                            <th></th>
                            <th style="width: 10%"></th>
                            <th style="width: 10%"></th>
                            <th style="width: 10%"></th>
                            <th></th>
                            </tr>
                        </thead>
                    </table>
        
                </div>
            </div>
        </div>
                
        
        
    
    </form>

    <script>

        function montrecompetitions() {
            self.location = "sportif.php?id="+getUrlVars()["id"];
        }
        function montrestats() {
            self.location = "stats.php?id="+getUrlVars()["id"];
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

       


        app.controller('namesCtrl', function ($scope, $http,$filter) {
            var url = './services/service.php/matchs?id='+getUrlVars()["id"];

            

            $http.get(url)
                        .then(function (response) {
                            console.log(response);

                            $("#alert").alert('close');
                            $scope.sportif = response.data;
                            var d = $scope.sportif.naissance.slice(0, 10).split('-');
                            $scope.sportif.naissance = d[2] + '/' + d[1] + '/' + d[0];

                            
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
</body>
</html>