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
                    Connexion
                </div>
                <div class="panel-body">
                    pseudo <br />
                    <input ng-model="pseudo" type="text" class="form-control" style="width:100%">
                    <br />
                    mot de passe <br />
                    <input ng-model="mdp" type="password" class="form-control" style="width:100%">
                </div>
                <div class="panel-footer">
                    <button type="button" class="btn btn-primary" ng-click="Connexion()">Se connecter</button>
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Annuler</button>
                </div>
            </div>

        </div>

    </form>

    <script>




        var app = angular.module('myApp', []);




        app.controller('namesCtrl', function ($scope, $http, $filter) {
            $scope.pseudo = "";
            $scope.mdp = "";
            try {
                sessionStorage.removeItem("JWTToken");
            } catch (e) {
                //La clé n'existe pas
            }
            $scope.Connexion = function () {
                if ($scope.pseudo != "" && $scope.mdp != "") {

                    var url = "./services/service.php/login"
                    $http({
                        method: 'POST',
                        url: url,
                        data: { pseudo: $scope.pseudo, mdp: $scope.mdp },
                        headers: {
                            'Content-Type': 'application/json'
                        },

                    })
                        .then(function (response) {

                            console.log(response);


                            if (response.data.token) {
                                $scope.logged = true;
                                sessionStorage.setItem("JWTToken", response.data.token);
                            } else {
                                $scope.logged = false;
                                sessionStorage.removeItem("JWTToken");
                            }
                            $scope.pseudo = "";
                            $scope.mdp = "";
                            self.location="index.hml";
                        });
                }

            }

        });



    </script>
</body>

</html>