<?php

//////////////////////////////////////////////////////////////// functions

function ibras_dellusers($ip, $username, $password, int $timeout = 7)
{
    $url = "http://{$ip}/cgi-bin/AccessUser.cgi?action=removeAll";

    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL            => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS      => 5,
        CURLOPT_CONNECTTIMEOUT => $timeout,   // evita ficar pendurado
        CURLOPT_TIMEOUT        => $timeout,
        CURLOPT_HTTPAUTH       => CURLAUTH_DIGEST,
        CURLOPT_USERPWD        => "{$username}:{$password}",
    ]);

    $body = curl_exec($ch);
    $err  = curl_error($ch);
    $no   = curl_errno($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    // Normalmente o firmware responde "OK" (text/plain) em sucesso
    $ok = ($body !== false) && ($code >= 200 && $code < 300) && (stripos((string)$body, 'OK') !== false);

    return [
        'ok'        => $ok,
        'http_code' => $code,
        'errno'     => $no,
        'error'     => $err,
        'body'      => ($body === false ? '' : (string)$body),
    ];
}

function ibras_deluser_ind($ip, $username, $password, $userID)
{

    $url = "http://" . $ip . "/cgi-bin/AccessUser.cgi?action=removeMulti&UserIDList[0]=" . urlencode($userID);

    $curl = curl_init();

    curl_setopt_array($curl, array(
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_ENCODING => '',
        CURLOPT_MAXREDIRS => 10,
        CURLOPT_TIMEOUT => 0,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
        CURLOPT_CUSTOMREQUEST => 'GET',
        CURLOPT_HTTPHEADER => array(
            'Content-Type: application/json'
        ),
        CURLOPT_HTTPAUTH => CURLAUTH_DIGEST,
        CURLOPT_USERPWD => $username . ':' . $password,
    ));

    $response = curl_exec($curl);

    curl_close($curl);

    return $response;
}


function ibras_addusers($ip, $username, $password, $userList)
{

    $url = "http://" . $ip . "/cgi-bin/AccessUser.cgi?action=insertMulti";

    $curl = curl_init();

    curl_setopt_array($curl, array(
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_ENCODING => '',
        CURLOPT_MAXREDIRS => 10,
        CURLOPT_TIMEOUT => 0,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
        CURLOPT_CUSTOMREQUEST => 'POST',
        CURLOPT_POSTFIELDS => json_encode(['UserList' => $userList]),
        CURLOPT_HTTPHEADER => array(
            'Content-Type: application/json'
        ),
        CURLOPT_HTTPAUTH => CURLAUTH_DIGEST,
        CURLOPT_USERPWD => $username . ':' . $password,
    ));

    $response = curl_exec($curl);

    curl_close($curl);

    return $response;
}

function ibras_addusers_ind($ip, $username, $password, $us_id, $us_nome, $us_qrcode)
{

    $us_nome = str_replace(" %", "_", $us_nome);

    $url = "http://" . $ip . "/cgi-bin/recordUpdater.cgi?action=insert&name=AccessControlCard&CardName=$us_nome&CardNo=$us_qrcode&UserID=$us_id&CardStatus=0&ValidDateStart=20151022%20093811&ValidDateEnd=20451222%20093811";

    $curl = curl_init();

    curl_setopt_array($curl, array(
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_ENCODING => '',
        CURLOPT_MAXREDIRS => 10,
        CURLOPT_TIMEOUT => 0,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
        CURLOPT_CUSTOMREQUEST => 'GET',
        CURLOPT_HTTPHEADER => array(
            'Content-Type: application/json'
        ),
        CURLOPT_HTTPAUTH => CURLAUTH_DIGEST,
        CURLOPT_USERPWD => $username . ':' . $password,
    ));

    $response = curl_exec($curl);

    curl_close($curl);

    return $response;
}


function ibras_addface($ip, $username, $password, $faceList)
{

    $url = "http://" . $ip . "/cgi-bin/AccessFace.cgi?action=insertMulti";

    $curl = curl_init();

    curl_setopt_array($curl, array(
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_ENCODING => '',
        CURLOPT_MAXREDIRS => 10,
        CURLOPT_TIMEOUT => 0,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
        CURLOPT_CUSTOMREQUEST => 'POST',
        CURLOPT_POSTFIELDS => json_encode(['FaceList' => $faceList]),
        CURLOPT_HTTPHEADER => array(
            'Content-Type: application/json'
        ),
        CURLOPT_HTTPAUTH => CURLAUTH_DIGEST,
        CURLOPT_USERPWD => $username . ':' . $password,
    ));

    $response = curl_exec($curl);

    curl_close($curl);

    return $response;
}

function ibras_addcard($ip, $username, $password, $cardList)
{

    $url = "http://" . $ip . "/cgi-bin/AccessCard.cgi?action=insertMulti";

    $curl = curl_init();

    curl_setopt_array($curl, array(
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_ENCODING => '',
        CURLOPT_MAXREDIRS => 10,
        CURLOPT_TIMEOUT => 0,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
        CURLOPT_CUSTOMREQUEST => 'POST',
        CURLOPT_POSTFIELDS => json_encode(['CardList' => $cardList]),
        CURLOPT_HTTPHEADER => array(
            'Content-Type: application/json'
        ),
        CURLOPT_HTTPAUTH => CURLAUTH_DIGEST,
        CURLOPT_USERPWD => $username . ':' . $password,
    ));

    $response = curl_exec($curl);

    curl_close($curl);

    return $response;
}

function ibras_getac($ip, $username, $password, $start)
{

    $url = "http://" . $ip . "/cgi-bin/recordFinder.cgi?action=find&name=AccessControlCardRec&StartTime=" . $start . "";

    $curl = curl_init();

    curl_setopt_array($curl, array(
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_ENCODING => '',
        CURLOPT_MAXREDIRS => 10,
        CURLOPT_TIMEOUT => 7, // timeout de 7 segundos
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
        CURLOPT_CUSTOMREQUEST => 'GET',
        CURLOPT_HTTPHEADER => array(
            'Content-Type: application/json'
        ),
        CURLOPT_HTTPAUTH => CURLAUTH_DIGEST,
        CURLOPT_USERPWD => $username . ':' . $password,
    ));

    $response = curl_exec($curl);

    curl_close($curl);

    return $response;
}


/**
 * Retorna os MACs (PhysicalAddress) das interfaces do leitor.
 * Ex.: ['eth0' => 'bc:32:5f:48:59:34', 'eth2' => 'bc:32:5f:48:59:66']
 */
function ibras_get_physical_addresses(string $ip, string $username, string $password, int $timeout = 7): array
{
    $url = "http://{$ip}/cgi-bin/configManager.cgi?action=getConfig&name=Network";

    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL            => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS      => 5,
        CURLOPT_CONNECTTIMEOUT => $timeout,
        CURLOPT_TIMEOUT        => $timeout,
        CURLOPT_HTTPAUTH       => CURLAUTH_DIGEST,
        CURLOPT_USERPWD        => "{$username}:{$password}",
        // a API retorna text/plain; não precisa header especial
    ]);

    $resp = curl_exec($ch);
    $err  = curl_error($ch);
    curl_close($ch);

    if ($resp === false || $resp === null) {
        return ['error' => $err ?: 'sem-resposta'];
    }

    // Exemplo de linha:
    // table.Network.eth0.PhysicalAddress=bc:32:5f:48:59:34
    $out = [];
    foreach (preg_split('/\r\n|\r|\n/', (string)$resp) as $line) {
        if (preg_match('/^table\.Network\.(\w+)\.PhysicalAddress\s*=\s*([0-9a-f:]{11,})$/i', trim($line), $m)) {
            $iface = strtolower($m[1]);        // eth0, eth1, eth2, wlan0, etc.
            $mac   = strtolower($m[2]);
            $out[$iface] = $mac;
        }
    }

    return $out;
}
