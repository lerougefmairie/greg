<!DOCTYPE html>
<html>



<head><?php require __DIR__ . '/templates/_favicon.php'; ?>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <LINK rel="stylesheet" type="text/css" href="assets/legacy/css/Classement1.css" />
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.4.1/css/bootstrap.min.css">

    <title>Greg 2.5</title>

    <link href="assets/legacy/css/datepicker.css" rel="stylesheet" type="text/css" />
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.4.1/jquery.min.js"></script>   
    <script src="https://maxcdn.bootstrapcdn.com/bootstrap/4.4.1/js/bootstrap.min.js"></script>
    <script src="https://ajax.googleapis.com/ajax/libs/angularjs/1.6.9/angular.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.2/css/all.min.css" integrity="sha512-HK5fgLBL+xu6dm/Ii3z4xhlSUyZgTT9tuc/hSrtw6uzJOvgRr2a9jyxxT1ely+B+xFAmJKVSTbpM/CuL7qxO8w==" crossorigin="anonymous" />
</head>

<body>
<form ng-app="myApp" ng-controller="namesCtrl" name="myForm">

<?php require __DIR__ . '/templates/_site_navbar.php'; ?>
    
<div class="container-fluid">
    <div class="card">
        <h4 class="card-header">Rechercher une compétition</h4>
        <div class="card-body">
            <div class="row">
                <div class="col-12 col-sm-12 col-md-6 col-lg-3" style="margin-bottom: 15px;">
                    <label class="control-label" style="font-size: 100%;font-weight: 700;margin-bottom: 5px;display: inline-block;">Libellé :</label>
                    <input ng-model="libelle" class="form-control" style="width: 100%" />
                </div>
        
                <div class="col-12 col-sm-12 col-md-6 col-lg-3" style="margin-bottom: 15px;">
                    <label class="control-label" style="font-size: 100%;font-weight: 700;margin-bottom: 5px;display: inline-block;">Lieu :</label>
                    <input ng-model="lieu" class="form-control" style="width: 100%" />
                </div>
                
                <div class="col-12 col-sm-12 col-md-6 col-lg-3" style="margin-bottom: 15px;">
                    <label class="control-label" style="font-size: 100%;font-weight: 700;margin-bottom: 5px;display: inline-block;">Armes :</label>
                    <select ng-model="selArme" class="form-control">
                    <option ng-repeat="arme in armes" value="{{arme.id}}">{{arme.libelle}}</option>
                    </select>
                </div>
        
                <div class="col-12 col-sm-12 col-md-6 col-lg-3" style="margin-bottom: 15px;">
                    <label class="control-label" style="font-size: 100%;font-weight: 700;margin-bottom: 5px;display: inline-block;">Catégories :</label>
                    <select ng-model="categorie" class="form-control">
                    <option ng-repeat="categorie in categories" value="{{categorie.id}}">{{categorie.libelle}}</option>
                    </select>
                </div>
        
                <div class="col-12 col-sm-12 col-md-6 col-lg-3" style="margin-bottom: 15px;">
                    <label class="control-label" style="font-size: 100%;font-weight: 700;margin-bottom: 5px;display: inline-block;">Genres :</label>
                    <select ng-model="selGenre" class="form-control">
                    <option ng-repeat="genre in genres" value="{{genre.id}}">{{genre.libelle}}</option>
                    </select>
                    </div>
         
                <div class="col-12 col-sm-12 col-md-6 col-lg-3" style="margin-bottom: 15px;">
                    <label class="control-label" style="font-size: 100%;font-weight: 700;margin-bottom: 5px;display: inline-block;">Individuel / Equipe :</label>
                    <select ng-model="equipe" class="form-control">
                    <option ng-repeat="equipe in equipes" value="{{equipe.id}}">{{equipe.libelle}}</option>
                    </select>
                </div>
        
                <div class="col-12 col-sm-12 col-md-6 col-lg-3" style="margin-bottom: 15px;">
                    <label class="control-label" style="font-size: 100%;font-weight: 700;margin-bottom: 5px;display: inline-block;">année :</label>
                    <input ng-model="annee" class="form-control" style="width: 100%" />
                </div>
            </div>
        </div>
        <div class="card-footer">
            <a href="#" ng-click="rechercheEpreuve()" class="btn btn-sm btn-success">&nbsp;Rechercher</a>
        </div>
    </div>

    <div class="card">
        <h4 class="card-header">Rechercher un tireur</h4>
        <div class="card-body">
            <div class="row">
                <div class="col-12 col-sm-12 col-md-6 col-lg-3" style="margin-bottom: 15px;">
                    <label class="control-label" style="font-size: 100%;font-weight: 700;margin-bottom: 5px;display: inline-block;">Nom :</label>
                    <input ng-model="nom" class="form-control" style="width: 100%" />
                </div>
        
               <div class="col-12 col-sm-12 col-md-6 col-lg-3" style="margin-bottom: 15px;">
                    <label class="control-label" style="font-size: 100%;font-weight: 700;margin-bottom: 5px;display: inline-block;">Club :</label>
                    <input ng-model="club" class="form-control" style="width: 100%" />
                </div>
            </div>
        </div>
        <div class="card-footer">
            <a href="#" ng-click="rechercheTireur()" class="btn btn-sm btn-success">&nbsp;Rechercher</a>
        </div>
    </div>

    <div class="card">
        <h4 class="card-header">Rechercher un arbitre</h4>
        <div class="card-body">
            <div class="row">
                <div class="col-12 col-sm-12 col-md-6 col-lg-3" style="margin-bottom: 15px;">
                    <label class="control-label" style="font-size: 100%;font-weight: 700;margin-bottom: 5px;display: inline-block;">Nom :</label>
                    <input ng-model="nomArbitre" class="form-control" style="width: 100%" />
                </div>
            </div>
        </div>
        <div class="card-footer">
            <a href="#" ng-click="rechercheArbitre()" class="btn btn-sm btn-success">&nbsp;Rechercher</a>
        </div>
    </div>
    <div class="alert alert-warning" role="alert">
        Les données utilisées pour afficher les statistiques des arbitres sont parcellaires. Elles ne donnent qu'une tendance.<br/>
        Les arbitres ne sont pas toujours indiqués sur les matchs<br/>
        Les informations dont nous disposons concernent des épreuves. Les compétitions sont généralement composées de plusieurs épreuves (SDM15, SHM15, SDM17, ...).<br/>
        Par exemple, un circuit national M17 sur deux jours est composé de 4 épreuves (EDM17 samedi, EDM17 dimanche, EHM17 samedi, EHM17 dimanche). Un arbitre est alors compté sur les 4 épreuves même s'il n'a pas tout arbitré.
      </div>
    <div>
        version 2.8.6 du 18/01/2025 
    </div>
</div>

</form>

<script>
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

        app.controller('namesCtrl', function ($scope, $http) {

            $scope.lieu = "";
            $scope.libelle = "";
            $scope.selGenre = "-1";
            $scope.equipe = "-1";
            $scope.categorie = "0";
            $scope.selArme = "0";
            $scope.annee = "2025";
            $scope.nom = "";
            $scope.nomArbitre = "";
            $scope.club = "";           

            $scope.chargeListe = function () {
                var url = './services/service.php/init';               
                
                $http({
                    method: 'GET',
                    url: url,
                   
                }).then(function (response) {
                       
                        $scope.genres = response.data.genres;
                        $scope.categories = response.data.categories;
                        $scope.armes = response.data.armes;
                        $scope.equipes = response.data.equipes;                                 

                    });
            }
        
            $scope.chargeListe();

            $scope.rechercheEpreuve = function () {
                sessionStorage.setItem("lieu", $scope.lieu);
                sessionStorage.setItem("libelle", $scope.libelle);
                sessionStorage.setItem("selGenre", $scope.selGenre);
                sessionStorage.setItem("equipe", $scope.equipe);
                sessionStorage.setItem("categorie", $scope.categorie);
                sessionStorage.setItem("selArme", $scope.selArme);
                sessionStorage.setItem("annee", $scope.annee);
                self.location = 'ChercheEpreuve.php'
            }
            $scope.rechercheTireur = function () {
                sessionStorage.setItem("club", $scope.club);
                sessionStorage.setItem("nom", $scope.nom);
                self.location = 'ChercheTireur.php'
            }
            $scope.rechercheArbitre = function () {
                sessionStorage.setItem("nomArbitre", $scope.nomArbitre);
                self.location = 'ChercheArbitre.php'
            }


        });

</script>
</body>

</html>