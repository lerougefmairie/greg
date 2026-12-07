<!DOCTYPE html>
<html>
    <head><?php require __DIR__ . '/templates/_favicon.php'; ?>
    <meta charset="utf-8" />
    <title>Greg 2.5</title>
    <meta name="viewport" content="width=device-width, initial-scale=1"/>
    

    
</head>
<body>
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.4.1/css/bootstrap.min.css"/>
    <link rel="stylesheet" href="https://cdn.datatables.net/1.10.20/css/dataTables.bootstrap4.min.css" />

    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.4.1/jquery.min.js"></script>
    <script src="https://maxcdn.bootstrapcdn.com/bootstrap/4.4.1/js/bootstrap.min.js"></script>
    <script src="https://ajax.googleapis.com/ajax/libs/angularjs/1.6.9/angular.min.js"></script>
    <script src="https://kit.fontawesome.com/a076d05399.js"></script>
    <script src="https://cdn.datatables.net/1.10.20/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.10.20/js/dataTables.bootstrap4.min.js"></script>



    <script>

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
         app.controller('namesCtrl', function($scope, $http) {
                var start=1;
                if (getUrlVars()["start"]!=null) {
                    start = getUrlVars()["start"];
                }


                $scope.traitementEncours = false;

                if (!sessionStorage.JWTToken) {
                    self.location = "accueil.php";
                }
                $scope.epreuves =[];
                var url='services/service.php/MAJAll?start='+start;
                $http.get(url).then(
                    response=>{
                        console.log(response.data);
                        $scope.epreuves = response.data.epreuves;
                        $scope.epreuves.forEach(o=>{
                            o.traite=false;
                        });
                    },
                    error=>{
                        console.error(error);
                    }
                );


                $scope.traitee=()=>{
                    return $scope.epreuves.filter(o=>o.traite==true).length;
                }

                $scope.current={id:0,libelle:''};
                $scope.etat="attente";
                $scope.suivant=()=>{
                    $scope.etat="en cours";
                    var suiv = $scope.epreuves.find(o=>o.traite==false);
                    if (suiv!=null) {
                        $scope.current = suiv;
                        var lien = 'services/service.php/rechargeArbitre?id='+suiv.id;
                        $http.get(lien).then(
                            response=>{
                                suiv.traite=true;
                                
                                $scope.suivant();
                            },
                            error=>{
                                $scope.etat="erreur";
                                console.error(error);
                            }
                        );
 
                    }
                }
        });





    </script>
    <div ng-app="myApp" ng-controller="namesCtrl" id="namesCtrl"> 
        <a ng-click="suivant()" class="btn btn-primary" ng-show="epreuves.length>0 && etat=='attente'">Lancement</a><br/>
        {{traitee()}}/{{epreuves.length}} - {{current.libelle}} - {{etat}}
        <table>
            <tr ng-repeat="item in epreuves">
                <td>{{item.id}}</td>
                <td>{{item.libelle}}</td>
                <td>{{item.traite}}</td>
            </tr>
        </table>



    </div>

</body>

</html>
