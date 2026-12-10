<?php require_once 'header.php'; ?>
<form action="relnotas.php" method="post" role="form" class="form-horizontal">
<div class="form-group">
    <div class="col-sm-10">
<select name="codturma" id="codturma" class="form-control">
<option>[Turma]</option>
<?php
$cmd = "SELECT codturma, c.descricao as curso , t.descricao as turma ".
        "FROM turma t " .
        "INNER JOIN curso c ON t.codcurso = c.codcurso ".
        "ORDER BY c.descricao, t.descricao";
$tbl = $db->prepare($cmd);
$tbl->execute();
while ($row = $tbl->fetch()){
    echo "<option value='$row[codturma]' ";
    if (isset($_REQUEST['codturma']))
        if ($row['codturma'] == $_REQUEST['codturma'])
            echo " selected";
    echo ">$row[curso] - $row[turma]</option>";
}
?>
</select>
</div>
<div class="col-sm-2">
    				<button type="submit" class="btn btn-primary">Filtrar</button>
			</div>
</div>
</form>
<?php
if (isset($_REQUEST["codturma"])) {
    # tarefas agrupadas pela sigla
    $cmd = "SELECT t.sigla ".
            "FROM tarefaturma tt ".
            "INNER JOIN tarefa t ON t.codtarefa = tt.codtarefa ".
            "WHERE tt.codturma = :codturma " .
            #"AND tt.codtarefaturma <> 6 ".
            #"AND t.sigla <> 'AVALIAÇÃO-SUB' ".
            "GROUP BY t.sigla ".
            "ORDER BY t.sigla ASC";
    $tblTarefas = $db->prepare($cmd);
    $tblTarefas->bindValue(':codturma', $_REQUEST['codturma'], PDO::PARAM_INT);
    $tblTarefas->execute();
    $tarefas = array();
    while ($row = $tblTarefas->fetch(PDO::FETCH_ASSOC)) {
        $tarefas[] = $row;
    }
    # alunos
    $cmd = "SELECT a.codaluno, a.nome, a.email, codturma ".
                "FROM aluno a ".
                "INNER JOIN turmaaluno ta ON a.codaluno = ta.codaluno ".
                "WHERE codturma = :codturma ".
                "ORDER BY a.nome";
    $tblAlunos = $db->prepare($cmd);
    $tblAlunos->bindValue(':codturma', $_REQUEST['codturma'], PDO::PARAM_INT);
    $tblAlunos->execute();
    while ($row = $tblAlunos->fetch(PDO::FETCH_ASSOC)) {
        $alunos[] = $row;
    }
    # notas: maior nota por aluno e sigla da tarefa
    $cmd = "SELECT tta.codaluno, t.sigla, MAX(tta.notafinal) AS notafinal ".
                "FROM tarefaturmaaluno tta ".
                "INNER JOIN tarefaturma tt ON tta.codtarefaturma = tt.codtarefaturma ".
                "INNER JOIN tarefa t ON t.codtarefa = tt.codtarefa ".
                "WHERE tt.codturma = :codturma ".
                #"AND tt.codtarefaturma <> 6 ".
                #"AND t.sigla <> 'AVALIAÇÃO-SUB' ".
                "GROUP BY tta.codaluno, t.sigla";
    $tblNotas = $db->prepare($cmd);
    $tblNotas->bindValue(':codturma', $_REQUEST['codturma'], PDO::PARAM_INT);
    $tblNotas->execute();
    $notas = array();
    while ($row = $tblNotas->fetch(PDO::FETCH_ASSOC)) {
        $notas[$row["codaluno"]][$row["sigla"]] = $row["notafinal"];
    }
    # exibição
    echo "<table class=\"table\">".
            "<tr>".
            "<th>Aluno</th>".
            "<th>E-mail</th>";
    foreach ($tarefas as $tarefa) {
        echo "<th>$tarefa[sigla]</th>";
    }
    echo "<th>FINAL</th></tr>";
    foreach ($alunos as $aluno) {
        echo "<tr>";
        echo "<td>$aluno[nome]</td>";
        echo "<td>$aluno[email]</td>";
        $notaTotal = 0;
        foreach ($tarefas as $tarefa) {
            $sigla = $tarefa["sigla"];
            $nota = isset($notas[$aluno["codaluno"]][$sigla])
                    ? $notas[$aluno["codaluno"]][$sigla]
                    : null;

            if ($nota !== null) {
                $notaTotal += $nota;
                echo "<td class=\"text-center\">$nota</td>\n";
            } else {
                echo "<td class=\"text-center\"></td>\n";
            }
        }
        $notaFinal = round($notaTotal / count($tarefas));
        echo "<td class=\"text-center\">$notaFinal</td>";
        echo "</tr>";
    }
    echo "</table>";
}
?>
    </div>
</body>
</html>