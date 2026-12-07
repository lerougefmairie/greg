<?php
declare(strict_types=1);
function fredDate(string $date): string {
 $d=DateTimeImmutable::createFromFormat('!Y-m-d',$date);
 return $d && $d->format('Y-m-d')===$date?$d->format('d-m-Y'):$date;
}
function fredDateTime(string $value): string {
 $d=DateTimeImmutable::createFromFormat('!Y-m-d\TH:i',$value,new DateTimeZone('Europe/Paris'));
 return $d && $d->format('Y-m-d\TH:i')===$value?$d->format('d-m-Y H:i'):$value;
}
