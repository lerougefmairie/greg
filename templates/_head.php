<?php // En-tete commun des vues de competition. ?>



<head><?php require __DIR__ . '/_favicon.php'; ?>



  <meta charset="UTF-8"/>



  <meta http-equiv="X-UA-Compatible" content="IE=edge"/>



  <meta name="viewport" content="width=device-width, initial-scale=1"/>



  <title>Greg 2.5</title>



  <link rel="stylesheet" type="text/css" href="css/greg5.css?v=mobile-tableau"/>



  <link href="css/bootstrap.css" rel="stylesheet"/>



  <link rel="stylesheet" href="css/competition.css?v=20261207-t16-titre"/>
  <script src="js/team-match.js?v=20261116x" defer></script>
</head>







<script>



window.addEventListener('load', function () {



  var params = new URLSearchParams(window.location.search);







  if (params.get('scroll') === '1') {



    var epreuve = params.get('epreuve');



    var mode    = params.get('mode');







    // Bouton Arrêt



    var btn = document.createElement('a');



    params.delete('scroll');

    btn.href = 'index.php?' + params.toString();



    btn.innerHTML = '<button type="button" class="btn btn-danger" '



      + 'style="position:fixed;top:10px;right:30px;z-index:9999">Arrêt</button>';



    document.body.appendChild(btn);







    // Défilement avec jQuery (disponible après load)



    jQuery(function ($) {



      function scrollToPosition(position) {



        var vitesse = document.body.scrollHeight * 20;



        $("html,body").animate({



          scrollTop: position



        }, vitesse, 'linear', function () {



          window.scrollTo(0, 0);



          window.location.reload();



        });



      }



      scrollToPosition(document.body.scrollHeight);



    });



  }



});



</script>
