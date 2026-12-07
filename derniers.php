<!DOCTYPE html>
<html>

<head><?php require __DIR__ . '/templates/_favicon.php'; ?>
    <meta charset="utf-8" />

    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate" />
    <meta http-equiv="Pragma" content="no-cache" />
    <meta http-equiv="Expires" content="0" />

    <title>Greg 2.5</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.4.1/css/bootstrap.min.css">
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.4.1/jquery.min.js"></script>
   
    <script src="https://maxcdn.bootstrapcdn.com/bootstrap/4.4.1/js/bootstrap.min.js"></script>
    <script src="https://ajax.googleapis.com/ajax/libs/angularjs/1.6.9/angular.min.js"></script>
    <script src="https://ajax.googleapis.com/ajax/libs/angularjs/1.6.9/angular-sanitize.min.js"></script>
   
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.2/css/all.min.css" integrity="sha512-HK5fgLBL+xu6dm/Ii3z4xhlSUyZgTT9tuc/hSrtw6uzJOvgRr2a9jyxxT1ely+B+xFAmJKVSTbpM/CuL7qxO8w==" crossorigin="anonymous" />
</head>

<body>




    <div ng-app="myApp" ng-controller="namesCtrl" name="myForm">

        <p ng-if="erreurChargement" role="status">Impossible de charger les derniers résultats.</p>

        <table style="font-size: small;">
            <tbody>
                <tr ng-repeat="lieu in lieux()" ng-click="changeLieu(lieu)" style="cursor:pointer;">
                    <td>
                        <table>
                            <thead>
                                <tr>
                                    <th>
                                        <i ng-class="currentLieu==lieu.label.toLowerCase()?'far fa-folder-open':'far fa-folder'"></i>
                                    </th>
                                    <th style="text-transform: capitalize;" ng-bind-html="infoLieu(lieu) | trust">
                                        
                                    </th>
                                </tr>
                            </thead>
                            <tbody ng-show="currentLieu==lieu.label.toLowerCase()">
                                <tr ng-repeat="competition in lieu.epreuves">
                                    <td style="vertical-align: top;"  ng-bind-html="badgeEpreuve(competition) | trust">
                                        
                                    </td>
                                    <td>
                                        
                                        <a ng-href="index.php?epreuve={{competition.id}}" target="_blank" title="{{competition.libelle}}">{{competition.libArme}}{{competition.libSexe}}{{competition.libCategorie}} {{competition.libEquipe}} {{competition.suffix}}</a>
                                        
                                        
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </td>
                </tr>
            </tbody>
        </table>




       
       
       

       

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

        app.filter("trust", ['$sce', function($sce) {
            return function(htmlCode){
                return $sce.trustAsHtml(htmlCode);
            }
        }]);


        app.controller('namesCtrl', ($scope, $http, $interval)=> {

            $scope.competitions=[];
            $scope.jours=8;
            if (getUrlVars()["jours"]!=null) {
                $scope.jours=getUrlVars()["jours"];
            }
           
            function signalerErreur() {
                $scope.erreurChargement = true;
            }

            $scope.chargeListe = function () {
                return $http.get('./services/service.php/derniersResultats', {
                    params: {jours: $scope.jours},
                    timeout: 15000
                }).then((response) => {
                    if (!Array.isArray(response.data)) {
                        signalerErreur();
                        return;
                    }

                    const competitions = [];
                    response.data.forEach(epreuve=>{

                        let label = $scope.traiteLieu(epreuve.lieu);
                        let compet = competitions.find(o=>o.label==label);
                        if (compet==null) {
                            compet={
                                label:label,
                                libelle:epreuve.libelle,
                                modification:epreuve.modification,
                                deltaHeures:epreuve.deltaHeures,
                                deltaJour:epreuve.deltaJour,
                                deltaMinutes:epreuve.deltaMinutes,
                                deltaSecondes:epreuve.deltaSecondes,
                                epreuves:[]
                            };
                            competitions.push(compet);
                        }
                        epreuve.suffix = $scope.traiteSufix(epreuve.lieu);
                        compet.epreuves.push(epreuve);
                    });
                    $scope.competitions = competitions;
                    $scope.erreurChargement = false;
                }, signalerErreur);
            };
            $scope.chargeListe();
            const rafraichissement = $interval($scope.chargeListe, 60000);
            $scope.$on('$destroy', () => $interval.cancel(rafraichissement));
            $scope.liste=(lieu)=>{
                if ($scope.competitions!=null)  {
                    var tab= $scope.competitions.filter(o=>$scope.traiteNom(o.lieu).toLowerCase()==$scope.traiteNom(lieu).toLowerCase());
                    
                    return tab;
                }
                return [];
            }

           $scope.lieux=()=>{
                
               //return $scope.competitions.map(o=>{o.lieu,o.deltaJours}).filter((value, index, self) => self.indexOf(value.lieu) === index);
               var tab =   $scope.competitions;                                            
               
               
               return tab;
           }

           $scope.currentLieu='';
           $scope.changeLieu=(lieu)=>{
             if ($scope.currentLieu!=lieu.label) {
                $scope.currentLieu=lieu.label;
             } else {
                $scope.currentLieu='';
             }
            
           }
            
           $scope.traiteNom=(nom)=>{
            
         /*   var ind = nom.indexOf('[');
           
            var nom2=nom;
            if (ind>0) {
                nom2 = nom.substr(0,ind);
            }
           
            return nom2;*/
            return nom;
           }

           $scope.traiteLieu=(nom)=>{
               var nom2=(nom==null || nom=='')?"sans lieu":nom.trim().toLowerCase();
               nom2=nom2.replaceAll('_',' ').replaceAll('-',' ');
               var ind = nom2.indexOf('[');
               if (ind>0) {
                   nom2 = nom2.substr(0,ind);
               }
              
               return nom2;
            }

            $scope.traiteSufix=(nom)=>{
               var nom2=(nom==null || nom=='')?"sans lieu":nom.trim().toLowerCase();
              
               var ind1 = nom2.indexOf('[');
               var ind2 = nom2.indexOf(']');
               if (ind1>0 && ind2>ind1) {
                   nom2 = nom2.substr(ind1,ind2);
               } else {
                   nom2="";
               }
              
               return nom2;
            }

           

           $scope.infoLieu=(element)=>{
           //    console.log(element);
               let res= element.label+" ";
               if (element.deltaJour>0) {
                   
                   if (element.deltaJour<3) {
                        res+='<span class="badge badge-primary">'+element.deltaJour+" j</span>";
                   } else {
                        res+='<span class="badge badge-secondary">'+element.deltaJour+" j</span>";
                   }
               } else if (element.deltaHeures>0) {
                    res+='<span class="badge badge-success">'+element.deltaHeures+" h</span>";
               } else if (element.deltaMinutes>0) {
                    res+='<span class="badge badge-danger">'+element.deltaMinutes+" m</span>";
               } else if (element.deltaSecondes>0) {
                    res+='<span class="badge badge-danger">'+element.deltaSecondes+" s</span>";
               }
               return res;
           }

           $scope.infoEpreuve=(element)=>{
           //    console.log(element);
               let res= element.libelle+" "+element.libArme+" "+element.libSexe+" "+element.libCategorie+" ";
               if (element.deltaJour>0) {
                   
                   if (element.deltaJour<3) {
                        res+='<span class="badge badge-primary">'+element.deltaJour+" j</span>";
                   } else {
                        res+='<span class="badge badge-secondary">'+element.deltaJour+" j</span>";
                   }
               } else if (element.deltaHeures>0) {
                    res+='<span class="badge badge-success">'+element.deltaHeures+" h</span>";
               } else if (element.deltaMinutes>0) {
                    res+='<span class="badge badge-danger">'+element.deltaMinutes+" m</span>";
               } else if (element.deltaSecondes>0) {
                    res+='<span class="badge badge-danger">'+element.deltaSecondes+" s</span>";
               }

               

               return res;
           }

           $scope.badgeEpreuve=(element)=>{
            let res= "";
               if (element.deltaJour>0) {
                   
                   if (element.deltaJour<3) {
                        res+='<span class="badge badge-primary">'+element.deltaJour+" j</span>";
                   } else {
                        res+='<span class="badge badge-secondary">'+element.deltaJour+" j</span>";
                   }
               } else if (element.deltaHeures>0) {
                    res+='<span class="badge badge-success">'+element.deltaHeures+" h</span>";
               } else if (element.deltaMinutes>0) {
                    res+='<span class="badge badge-danger">'+element.deltaMinutes+" m</span>";
               } else if (element.deltaSecondes>0) {
                    res+='<span class="badge badge-danger">'+element.deltaSecondes+" s</span>";
               }
               return res;
           }

        });



    </script>
</body>

</html>