<!DOCTYPE html>
<html>

<head><?php require __DIR__ . '/templates/_favicon.php'; ?>

    <title>Greg 2.5</title>
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <LINK rel="stylesheet" type="text/css" href="assets/legacy/css/Classement1.css" />
    <!--<link href="assets/legacy/css/bootstrap.css" rel="stylesheet" />-->
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.4.1/css/bootstrap.min.css">

    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.4.1/jquery.min.js"></script>
    <script src="https://maxcdn.bootstrapcdn.com/bootstrap/4.4.1/js/bootstrap.min.js"></script>
    <script src="https://ajax.googleapis.com/ajax/libs/angularjs/1.6.9/angular.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.2/css/all.min.css"
        integrity="sha512-HK5fgLBL+xu6dm/Ii3z4xhlSUyZgTT9tuc/hSrtw6uzJOvgRr2a9jyxxT1ely+B+xFAmJKVSTbpM/CuL7qxO8w=="
        crossorigin="anonymous" />
    <script src="https://cdn.datatables.net/1.10.20/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.10.20/js/dataTables.bootstrap4.min.js"></script>
    <meta charset="utf-8" />
</head>

<body>

    <script>
        var urlapplication = window.location.protocol + '//' + window.location.host;





        function EffaceEpreuve(data) {

            var microappscope = angular.element($("#myForm")).scope();

            microappscope.EffaceEpreuve(data);
            //pere=id;
        }




        function getUrlVars() {
            var vars = [];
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
            $scope.etatRecherche = "Recherche en cours ...";

            $scope.admin = sessionStorage.JWTToken != null;

            $scope.MontreTable = function () {
                if ($scope.tableepreuve != null) {
                    $scope.tableepreuve.destroy();
                }
                $scope.tableepreuve = $('#tableepreuve').DataTable({
                    paging: false,
                    info: false,
                    searching: false,
                    order: [
                        [2, "asc"]
                    ],
                    language: {
                        "url": "//cdn.datatables.net/plug-ins/9dcbecd42ad/i18n/French.json"
                    },
                    data: $scope.epreuves,


                    columns: [

                        {
                            data: null, title: '', "orderable": false, className: 'dt-body-center', title: 'Voir',
                            "render": function (data, type, row, meta) {
                                return "<a href=\"index.php?epreuve=" + data.id + "\"  title=\"" + data.libelle + "\" target=\"_blank\"><i class=\"far fa-eye\"></i></a>";
                            }

                        },
                        {
                            data: null,
                            render: function (data, type, row, meta) {
                                if (type === 'sort') {
                                    return data.date;
                                }
                                var d = data.date.toString().slice(0, 10).split('-');

                                return d[2] + '/' + d[1] + '/' + d[0];
                            },
                            title: 'date', className: 'dt-body-center'
                        },
                        { data: null, render: "libelle", title: 'Libellé' },
                        { data: null, render: "libArme", title: 'Arme', className: 'dt-body-center' },
                        { data: null, render: "libSexe", title: 'Genre', className: 'dt-body-center' },
                        { data: null, render: "libcate", title: 'Catégorie', className: 'dt-body-center' },
                        { data: null, render: "lieu", title: 'Lieu' },




                        {
                            data: null, title: '', "orderable": false, className: 'dt-body-center', title: 'XML',
                            "render": function (data, type, row, meta) {
                                return "<a href=\"services/service.php/fichier?id=" + data.id + "\"  title=\"" + data.libelle + "\" target=\"_blank\"><i class=\"fas fa-download\"></i></a>";
                            }

                        },
                        {
                            data: null,
                            title: '',
                            "orderable": false,
                            visible: $scope.admin,
                            "render": function (data, type, row, meta) {
                                if ($scope.admin) {
                                    return "<a href=\"modifierEpreuve.php?id=" + data.id + "\"  title=\"" + data.libelle + "\" class=\"btn btn-sm btn-link\"><i class=\"far fa-edit\"></i></a>";
                                } else {
                                    return "";
                                }

                            }

                        },
                        {
                            data: null,
                            title: '',
                            "orderable": false,
                            visible: $scope.admin,
                            "render": function (data, type, row, meta) {
                                if ($scope.admin) {
                                    return '<button onclick="EffaceEpreuve(' + data.id + ')"  title="' + data.libelle + '" class="btn btn-sm btn-link"><i class="far fa-trash-alt" style="color:red"></i></button>';
                                } else {
                                    return "";
                                }

                            }

                        }

                    ]
                });
            };


            $scope.recherche = function () {
                var url = './services/service.php/epreuves';


                $scope.etatRecherche = "Recherche en cours ...";

                // $("#contenu").collapse('hide');


                sessionStorage.setItem("lieu", $scope.lieu);
                sessionStorage.setItem("libelle", $scope.libelle);
                sessionStorage.setItem("selGenre", $scope.selGenre);
                sessionStorage.setItem("categorie", $scope.categorie);
                sessionStorage.setItem("selArme", $scope.selArme);
                sessionStorage.setItem("equipe", $scope.equipe);
                sessionStorage.setItem("annee", $scope.annee);

                var params = {
                    lieu: $scope.lieu,
                    libelle: $scope.libelle,
                    sexe: $scope.selGenre,
                    categorie: $scope.categorie,
                    arme: $scope.selArme,
                    annee: $scope.annee,
                    equipe: $scope.equipe
                };


                $http({
                    method: 'GET',
                    url: url,
                    params: params
                })
                    .then(
                        (response) => {
                            console.log(response);

                            $scope.epreuves = response.data.epreuves;
                            $scope.genres = response.data.genres;
                            $scope.categories = response.data.categories;
                            $scope.armes = response.data.armes;
                            $scope.equipes = response.data.equipes;

                            $scope.etatRecherche = "";
                            $scope.MontreTable();
                            // $("#contenu").collapse('show');

                        },
                        (error) => {
                            console.error(error);
                        }
                    );
            }

            $scope.reverse = true;
            $scope.sortKey = 'date';
            $scope.sort = function (keyname) {

                $scope.sortKey = keyname; //set the sortKey to the param passed
                $scope.reverse = !$scope.reverse; //if true make it false and vice versa
            }



            $scope.currentPage = 1;
            $scope.pageSize = 250;


            $scope.lieu = "";
            $scope.libelle = "";
            $scope.selGenre = "-1";
            $scope.equipe = "-1";
            $scope.categorie = "0";
            $scope.selArme = "0";
            $scope.annee = "2026";


            if (sessionStorage.lieu != null && sessionStorage.lieu != "") {
                $scope.lieu = sessionStorage.lieu;
            }
            if (sessionStorage.libelle != null && sessionStorage.libelle != "") {
                $scope.libelle = sessionStorage.libelle;
            }


            if (sessionStorage.selGenre != null && sessionStorage.selGenre != "") {
                $scope.selGenre = sessionStorage.selGenre;
            }
            if (sessionStorage.equipe != null && sessionStorage.equipe != "") {
                $scope.equipe = sessionStorage.equipe;
            }
            if (sessionStorage.categorie != null && sessionStorage.categorie != "") {
                $scope.categorie = sessionStorage.categorie;
            }
            if (sessionStorage.selArme != null && sessionStorage.selArme != "") {
                $scope.selArme = sessionStorage.selArme;
            }
            if (sessionStorage.annee != null && sessionStorage.annee != "") {
                $scope.annee = sessionStorage.annee;
            }

            $scope.recherche();


            $scope.EffaceEpreuve = function (idepreuve) {
                var epreuve = $scope.epreuves.find(element => element.id == idepreuve);
                console.log(epreuve);

                var url = './services/service.php/effaceEpreuve?id=' + epreuve.id;
                var r = confirm("Voulez vous effacer cette épreuve " + epreuve.libelle + ' ' + epreuve.lieu);

                if (r == true) {
                    $http({
                        method: 'GET',
                        url: url,
                        headers: {
                            Authorization: 'Bearer ' + sessionStorage.JWTToken
                        }
                    })
                        .then(function (response) {

                            self.location = window.location.href;

                        });
                }
            }



        });
    </script>

    <script src="assets/legacy/js/login.js?ver=2.4"></script>








    <form ng-app="myApp" ng-controller="namesCtrl" id="myForm">

        
        <?php require __DIR__ . '/templates/_site_navbar.php'; ?>


        <div class="container-fluid">


            <div class="card">
                <h4 class="card-header" style="text-transform: capitalize;">
                    Rechercher une compétition
                </h4>
                <div class="card-body">
                    <div class="row">
                        <div class="col-12 col-sm-12 col-md-6 col-lg-3" style="margin-bottom: 15px;">
                            <label class="control-label"
                                style="font-size: 100%;font-weight: 700;margin-bottom: 5px;display: inline-block;">Libellé
                                :</label>
                            <input ng-model="libelle" class="form-control" style="width: 100%" />
                        </div>

                        <div class="col-12 col-sm-12 col-md-6 col-lg-3" style="margin-bottom: 15px;">
                            <label class="control-label"
                                style="font-size: 100%;font-weight: 700;margin-bottom: 5px;display: inline-block;">Lieu
                                :</label>
                            <input ng-model="lieu" class="form-control" style="width: 100%" />
                        </div>

                        <div class="col-12 col-sm-12 col-md-6 col-lg-3" style="margin-bottom: 15px;">
                            <label class="control-label"
                                style="font-size: 100%;font-weight: 700;margin-bottom: 5px;display: inline-block;">Armes
                                :</label>
                            <select ng-model="selArme" class="form-control">
                                <option ng-repeat="arme in armes" value="{{arme.id}}">{{arme.libelle}}</option>
                            </select>
                        </div>

                        <div class="col-12 col-sm-12 col-md-6 col-lg-3" style="margin-bottom: 15px;">
                            <label class="control-label"
                                style="font-size: 100%;font-weight: 700;margin-bottom: 5px;display: inline-block;">Catégories
                                :</label>
                            <select ng-model="categorie" class="form-control">
                                <option ng-repeat="categorie in categories" value="{{categorie.id}}">
                                    {{categorie.libelle}}
                                </option>
                            </select>
                        </div>

                        <div class="col-12 col-sm-12 col-md-6 col-lg-3" style="margin-bottom: 15px;">
                            <label class="control-label"
                                style="font-size: 100%;font-weight: 700;margin-bottom: 5px;display: inline-block;">Genres
                                :</label>
                            <select ng-model="selGenre" class="form-control">
                                <option ng-repeat="genre in genres" value="{{genre.id}}">{{genre.libelle}}</option>
                            </select>
                        </div>

                        <div class="col-12 col-sm-12 col-md-6 col-lg-3" style="margin-bottom: 15px;">
                            <label class="control-label"
                                style="font-size: 100%;font-weight: 700;margin-bottom: 5px;display: inline-block;">Individuel
                                / Equipe :</label>
                            <select ng-model="equipe" class="form-control">
                                <option ng-repeat="equipe in equipes" value="{{equipe.id}}">{{equipe.libelle}}</option>
                            </select>
                        </div>

                        <div class="col-12 col-sm-12 col-md-6 col-lg-3" style="margin-bottom: 15px;">
                            <label class="control-label"
                                style="font-size: 100%;font-weight: 700;margin-bottom: 5px;display: inline-block;">Année
                                :</label>
                            <input ng-model="annee" class="form-control" style="width: 100%" />
                        </div>
                    </div>
                </div>



                <div class="card-footer">
                    <a href="#" ng-click="recherche()" class="btn btn-sm btn-success"><i
                            class="fas fa-search"></i>&nbsp;Rechercher</a> &nbsp;
                    <labe>{{etatRecherche}}</labe>
                    <a href="./modifierEpreuve.php?id=0" class="btn btn-sm btn-success pull-right"
                        ng-show="admin"><i class="fas fa-plus"></i>&nbsp;Ajouter</a> &nbsp;
                </div>
            </div>





            <table id="tableepreuve" class="table table-striped table-bordered">
                <thead>
                    <tr>
                        <th style="width: 1%"></th>
                        <th style="width: 1%"></th>
                        <th></th>
                        <th style="width: 1%"></th>
                        <th style="width: 1%"></th>
                        <th style="width: 1%"></th>
                        <th></th>




                        <th style="width: 1%"></th>
                        <th style="width: 1%"></th>
                        <th style="width: 1%"></th>
                    </tr>
                </thead>
            </table>
            <login-ctrl></login-ctrl>


        </div>

    </form>


</body>

</html>