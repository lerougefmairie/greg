<!DOCTYPE html>
<html>

<head><?php require __DIR__ . '/templates/_favicon.php'; ?>
    <meta charset="utf-8" />

    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate" />
    <meta http-equiv="Pragma" content="no-cache" />
    <meta http-equiv="Expires" content="0" />

    <title>Greg 2.5</title>
    <meta name="viewport" content="width=device-width, initial-scale=1" />



    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.4.1/css/bootstrap.min.css">
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.4.1/jquery.min.js"></script>

    <script src="https://maxcdn.bootstrapcdn.com/bootstrap/4.4.1/js/bootstrap.min.js"></script>


    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.2/css/all.min.css"
        integrity="sha512-HK5fgLBL+xu6dm/Ii3z4xhlSUyZgTT9tuc/hSrtw6uzJOvgRr2a9jyxxT1ely+B+xFAmJKVSTbpM/CuL7qxO8w=="
        crossorigin="anonymous" />


    <script src="https://ajax.googleapis.com/ajax/libs/angularjs/1.6.9/angular.min.js"></script>
    <script src="https://ajax.googleapis.com/ajax/libs/angularjs/1.6.9/angular-sanitize.min.js"></script>

</head>

<body>




    <div ng-app="myApp" ng-controller="namesCtrl" name="myForm">
        <?php require __DIR__ . '/templates/_site_navbar.php'; ?>

        <div class="container-fluid">
            <div class="card" ng-repeat="lieu in lieux()">
                <h4 class="card-header" style="text-transform: capitalize;" ng-bind-html="infoLieu(lieu) | trust">

                </h4>

                <label>{{lieu.libelle}} {{lieu.date.toLocaleDateString('fr-FR')}}</label>
                <div class="row row-cols-4">
                    <div class="col" ng-repeat="competition in lieu.epreuves">
                        <label ng-bind-html="badgeEpreuve(competition) | trust"></label>&nbsp;<a
                            ng-href="index.php?epreuve={{competition.id}}"
                            target="_blank"
                            title="{{competition.libelle}}">{{competition.libArme}}{{competition.libSexe}}{{competition.libCategorie}}
                            {{competition.libEquipe}} {{competition.suffix}}</a>
                    </div>
                </div>

            </div>
        </div>









    </div>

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


        var app = angular.module('myApp', ['ngSanitize']);

        app.filter("trust", ['$sce', function ($sce) {
            return function (htmlCode) {
                return $sce.trustAsHtml(htmlCode);
            }
        }]);


        app.controller('namesCtrl', ($scope, $http, $sce) => {

            $scope.competitions = [];
            $scope.jours = 60;
            if (getUrlVars()["jours"] != null) {
                $scope.jours = getUrlVars()["jours"];
            }

            var compareCompetition = (a, b) => {
                if (a.deltaJour != b.deltaJour) {
                    return a.deltaJour - b.deltaJour;
                } else if (a.deltaHeures != b.deltaHeures) {
                    return a.deltaHeures - b.deltaHeures;
                } else if (a.deltaMinutes != b.deltaMinutes) {
                    return a.deltaMinutes - b.deltaMinutes;
                } else if (a.deltaSecondes != b.deltaSecondes) {
                    return a.deltaSecondes - b.deltaSecondes;
                } else {
                    return 1;
                }
            }
            $scope.chargeListe = function () {
                //var url = './data.json';
                var url = './services/service.php/derniersResultats?jours=' + $scope.jours;
                $scope.competitions = [];
                $http.get(url).then(
                    (response) => {
                        //$scope.competitions = response.data;
                        //console.table($scope.competitions);
                        //console.log("----- ici -----------");

                        var donnees = response.data.sort((a, b) => a.modification > b.modification);
                        donnees.forEach(epreuve => {
                            let label = $scope.traiteLieu(epreuve.lieu);
                            let id = $scope.traiteLieu(epreuve.lieu) + cleDimanche(new Date(epreuve.date));
                            let compet = $scope.competitions.find(o => o.id == id);
                            if (compet == null) {
                                compet = {
                                    label: label,
                                    id: label + cleDimanche(new Date(epreuve.date)),
                                    libelle: epreuve.libelle,
                                    modification: epreuve.modification,
                                    deltaHeures: epreuve.deltaHeures,
                                    deltaJour: epreuve.deltaJour,
                                    deltaMinutes: epreuve.deltaMinutes,
                                    deltaSecondes: epreuve.deltaSecondes,
                                    date: new Date(epreuve.date),
                                    epreuves: []
                                };
                                $scope.competitions.push(compet);
                            }
                            epreuve.suffix = $scope.traiteSufix(epreuve.lieu);
                            compet.epreuves.push(epreuve);
                        });
                        $scope.competitions = $scope.competitions.sort(compareCompetition);
                        console.log($scope.competitions);

                    },
                    (erreur) => { }
                );
            }
            $scope.chargeListe();
            $scope.liste = (lieu) => {
                if ($scope.competitions != null) {
                    var tab = $scope.competitions.filter(o => $scope.traiteNom(o.lieu).toLowerCase() == $scope.traiteNom(lieu).toLowerCase());

                    return tab;
                }
                return [];
            }

            $scope.lieux = () => {

                //return $scope.competitions.map(o=>{o.lieu,o.deltaJours}).filter((value, index, self) => self.indexOf(value.lieu) === index);
                var tab = $scope.competitions;


                return tab;
            }

            $scope.currentLieu = '';
            $scope.changeLieu = (lieu) => {
                if ($scope.currentLieu != lieu.id) {
                    $scope.currentLieu = lieu.id;
                } else {
                    $scope.currentLieu = '';
                }

            }

            var cleDimanche = (ladate) => {
                const day1 = ladate.getDay() == 0 ? 7 : ladate.getDay();
                // Sunday - Saturday : 0 - 6
                const day2 = new Date(ladate.getFullYear(), ladate.getMonth(), ladate.getDate() - day1 + 7);
                var str = day2.toJSON();
                return str.substring(0, 4) + str.substring(5, 7) + str.substring(8, 10);
            }

            $scope.traiteNom = (nom) => {

                /*   var ind = nom.indexOf('[');
                  
                   var nom2=nom;
                   if (ind>0) {
                       nom2 = nom.substr(0,ind);
                   }
                  
                   return nom2;*/
                return nom;
            }

            $scope.traiteLieu = (nom) => {
                var nom2 = (nom == null || nom == '') ? "sans lieu" : nom.trim().toLowerCase();
                nom2 = nom2.replaceAll('_', ' ').replaceAll('-', ' ');
                var ind = nom2.indexOf('[');
                if (ind > 0) {
                    nom2 = nom2.substr(0, ind);
                }

                return nom2;
            }

            $scope.traiteSufix = (nom) => {
                var nom2 = (nom == null || nom == '') ? "sans lieu" : nom.trim().toLowerCase();

                var ind1 = nom2.indexOf('[');
                var ind2 = nom2.indexOf(']');
                if (ind1 > 0 && ind2 > ind1) {
                    nom2 = nom2.substr(ind1, ind2);
                } else {
                    nom2 = "";
                }

                return nom2;
            }



            $scope.infoLieu = (element) => {
                //    console.log(element);
                let res = element.label + " ";
                if (element.deltaJour > 0) {

                    if (element.deltaJour < 3) {
                        res += '<span class="badge badge-primary">' + element.deltaJour + " j</span>";
                    } else {
                        res += '<span class="badge badge-secondary">' + element.deltaJour + " j</span>";
                    }
                } else if (element.deltaHeures > 0) {
                    res += '<span class="badge badge-success">' + element.deltaHeures + " h</span>";
                } else if (element.deltaMinutes > 0) {
                    res += '<span class="badge badge-danger">' + element.deltaMinutes + " m</span>";
                } else if (element.deltaSecondes > 0) {
                    res += '<span class="badge badge-danger">' + element.deltaSecondes + " s</span>";
                }
                return res;
            }

            $scope.infoEpreuve = (element) => {
                //    console.log(element);
                let res = element.libelle + " " + element.libArme + " " + element.libSexe + " " + element.libCategorie + " ";
                if (element.deltaJour > 0) {

                    if (element.deltaJour < 3) {
                        res += '<span class="badge badge-primary">' + element.deltaJour + " j</span>";
                    } else {
                        res += '<span class="badge badge-secondary">' + element.deltaJour + " j</span>";
                    }
                } else if (element.deltaHeures > 0) {
                    res += '<span class="badge badge-success">' + element.deltaHeures + " h</span>";
                } else if (element.deltaMinutes > 0) {
                    res += '<span class="badge badge-danger">' + element.deltaMinutes + " m</span>";
                } else if (element.deltaSecondes > 0) {
                    res += '<span class="badge badge-danger">' + element.deltaSecondes + " s</span>";
                }



                return res;
            }

            $scope.badgeEpreuve = (element) => {
                let res = "";
                if (element.deltaJour > 0) {

                    if (element.deltaJour < 3) {
                        res += '<span class="badge badge-primary">' + element.deltaJour + " j</span>";
                    } else {
                        res += '<span class="badge badge-secondary">' + element.deltaJour + " j</span>";
                    }
                } else if (element.deltaHeures > 0) {
                    res += '<span class="badge badge-success">' + element.deltaHeures + " h</span>";
                } else if (element.deltaMinutes > 0) {
                    res += '<span class="badge badge-danger">' + element.deltaMinutes + " m</span>";
                } else if (element.deltaSecondes > 0) {
                    res += '<span class="badge badge-danger">' + element.deltaSecondes + " s</span>";
                }
                return res;
            }

        });



    </script>
</body>

</html>