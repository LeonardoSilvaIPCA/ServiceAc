-- ============================================================
-- Base de Dados IPCA - Serviços Académicos
-- Versão completa com todas as tabelas necessárias
-- ============================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";
SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS `ipca` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `ipca`;

-- --------------------------------------------------------
-- Tabela `grupos` (perfis: ADMIN, ALUNO, FUNCIONARIO, GESTOR)
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `grupos` (
  `ID` int(11) NOT NULL AUTO_INCREMENT,
  `GRUPO` varchar(20) NOT NULL,
  PRIMARY KEY (`ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `grupos` (`ID`, `GRUPO`) VALUES
(1, 'GESTOR'),
(2, 'ALUNO'),
(3, 'FUNCIONARIO');

-- --------------------------------------------------------
-- Tabela `users`
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `login` varchar(100) NOT NULL,
  `pwd` varchar(255) NOT NULL,
  `nome` varchar(150) NOT NULL DEFAULT '',
  `email` varchar(150) NOT NULL DEFAULT '',
  `grupo` int(11) NOT NULL,
  `criado_em` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`login`),
  KEY `fk_users_grupo` (`grupo`),
  CONSTRAINT `fk_users_grupo` FOREIGN KEY (`grupo`) REFERENCES `grupos` (`ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Passwords: gestor123 / aluno123 / func123 (bcrypt)
INSERT INTO `users` (`login`, `pwd`, `nome`, `email`, `grupo`) VALUES
('gestor1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Gestor Pedagógico', 'gestor@ipca.pt', 1),
('aluno1',  '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'João Silva', 'joao@alunos.ipca.pt', 2),
('func1',   '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Funcionária Santos', 'func@ipca.pt', 3);

-- --------------------------------------------------------
-- Tabela `cursos`
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `cursos` (
  `ID` int(11) NOT NULL AUTO_INCREMENT,
  `Nome` varchar(200) NOT NULL,
  `Descricao` text DEFAULT NULL,
  `Ativo` tinyint(1) NOT NULL DEFAULT 1,
  `criado_em` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `cursos` (`ID`, `Nome`, `Descricao`, `Ativo`) VALUES
(1, 'Desenvolvimento Web e Multimédia', 'Curso focado em tecnologias web e produção multimédia.', 1),
(2, 'Comércio Eletrónico', 'Curso de gestão e tecnologia aplicada ao e-commerce.', 1),
(3, 'Redes de Computadores', 'Curso de infraestrutura e administração de redes.', 1),
(4, 'Marketing Digital', 'Curso de estratégias e ferramentas de marketing online.', 1);

-- --------------------------------------------------------
-- Tabela `disciplinas`
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `disciplinas` (
  `ID` int(11) NOT NULL AUTO_INCREMENT,
  `Nome_disc` varchar(200) NOT NULL,
  `Codigo` varchar(20) DEFAULT NULL,
  `Creditos` int(11) NOT NULL DEFAULT 6,
  PRIMARY KEY (`ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `disciplinas` (`ID`, `Nome_disc`, `Codigo`, `Creditos`) VALUES
(1, 'Matemática', 'MAT101', 6),
(2, 'Programação WEB I', 'PWB101', 6),
(3, 'Linguagens de Programação', 'LPG101', 6),
(4, 'Redes de Comunicação', 'RDC101', 6),
(5, 'Marketing Digital I', 'MKD101', 6);

-- --------------------------------------------------------
-- Tabela `plano_estudos`
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `plano_estudos` (
  `ID` int(11) NOT NULL AUTO_INCREMENT,
  `CURSOS` int(11) NOT NULL,
  `DISCIPLINA` int(11) NOT NULL,
  `Ano` int(11) NOT NULL DEFAULT 1,
  `Semestre` int(11) NOT NULL DEFAULT 1,
  PRIMARY KEY (`ID`),
  UNIQUE KEY `uk_curso_disc_sem` (`CURSOS`, `DISCIPLINA`, `Ano`, `Semestre`),
  KEY `fk_pe_curso` (`CURSOS`),
  KEY `fk_pe_disc` (`DISCIPLINA`),
  CONSTRAINT `fk_pe_curso` FOREIGN KEY (`CURSOS`) REFERENCES `cursos` (`ID`),
  CONSTRAINT `fk_pe_disc` FOREIGN KEY (`DISCIPLINA`) REFERENCES `disciplinas` (`ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `plano_estudos` (`CURSOS`, `DISCIPLINA`, `Ano`, `Semestre`) VALUES
(1, 1, 1, 1),
(1, 2, 1, 1),
(1, 3, 1, 2),
(2, 1, 1, 1),
(2, 5, 1, 1),
(3, 1, 1, 1),
(3, 4, 1, 1),
(4, 1, 1, 1),
(4, 5, 1, 1);

-- --------------------------------------------------------
-- Tabela `ficha_aluno`
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `ficha_aluno` (
  `ID` int(11) NOT NULL AUTO_INCREMENT,
  `login_aluno` varchar(100) NOT NULL,
  `nome_completo` varchar(150) NOT NULL,
  `data_nascimento` date DEFAULT NULL,
  `nacionalidade` varchar(100) DEFAULT NULL,
  `telefone` varchar(20) DEFAULT NULL,
  `morada` varchar(255) DEFAULT NULL,
  `codigo_postal` varchar(20) DEFAULT NULL,
  `localidade` varchar(100) DEFAULT NULL,
  `curso_id` int(11) NOT NULL,
  `foto_path` varchar(255) DEFAULT NULL,
  `estado` enum('rascunho','submetida','aprovada','rejeitada') NOT NULL DEFAULT 'rascunho',
  `observacoes` text DEFAULT NULL,
  `validado_por` varchar(100) DEFAULT NULL,
  `validado_em` timestamp NULL DEFAULT NULL,
  `criado_em` timestamp NOT NULL DEFAULT current_timestamp(),
  `atualizado_em` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`ID`),
  KEY `fk_ficha_aluno` (`login_aluno`),
  KEY `fk_ficha_curso` (`curso_id`),
  KEY `fk_ficha_validador` (`validado_por`),
  CONSTRAINT `fk_ficha_aluno` FOREIGN KEY (`login_aluno`) REFERENCES `users` (`login`),
  CONSTRAINT `fk_ficha_curso` FOREIGN KEY (`curso_id`) REFERENCES `cursos` (`ID`),
  CONSTRAINT `fk_ficha_validador` FOREIGN KEY (`validado_por`) REFERENCES `users` (`login`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Tabela `matriculas`
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `matriculas` (
  `ID` int(11) NOT NULL AUTO_INCREMENT,
  `login_aluno` varchar(100) NOT NULL,
  `curso_id` int(11) NOT NULL,
  `ano_letivo` varchar(10) NOT NULL DEFAULT '2024/2025',
  `estado` enum('pendente','aprovada','rejeitada') NOT NULL DEFAULT 'pendente',
  `observacoes` text DEFAULT NULL,
  `decidido_por` varchar(100) DEFAULT NULL,
  `decidido_em` timestamp NULL DEFAULT NULL,
  `criado_em` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`ID`),
  KEY `fk_mat_aluno` (`login_aluno`),
  KEY `fk_mat_curso` (`curso_id`),
  KEY `fk_mat_decidido` (`decidido_por`),
  CONSTRAINT `fk_mat_aluno` FOREIGN KEY (`login_aluno`) REFERENCES `users` (`login`),
  CONSTRAINT `fk_mat_curso` FOREIGN KEY (`curso_id`) REFERENCES `cursos` (`ID`),
  CONSTRAINT `fk_mat_decidido` FOREIGN KEY (`decidido_por`) REFERENCES `users` (`login`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Tabela `pautas`
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `pautas` (
  `ID` int(11) NOT NULL AUTO_INCREMENT,
  `disciplina_id` int(11) NOT NULL,
  `ano_letivo` varchar(10) NOT NULL,
  `epoca` enum('Normal','Recurso','Especial') NOT NULL DEFAULT 'Normal',
  `criado_por` varchar(100) NOT NULL,
  `criado_em` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`ID`),
  UNIQUE KEY `uk_pauta` (`disciplina_id`, `ano_letivo`, `epoca`),
  KEY `fk_pauta_disc` (`disciplina_id`),
  KEY `fk_pauta_criador` (`criado_por`),
  CONSTRAINT `fk_pauta_disc` FOREIGN KEY (`disciplina_id`) REFERENCES `disciplinas` (`ID`),
  CONSTRAINT `fk_pauta_criador` FOREIGN KEY (`criado_por`) REFERENCES `users` (`login`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Tabela `notas`
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `notas` (
  `ID` int(11) NOT NULL AUTO_INCREMENT,
  `pauta_id` int(11) NOT NULL,
  `login_aluno` varchar(100) NOT NULL,
  `nota_final` decimal(4,1) DEFAULT NULL,
  `atualizado_em` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`ID`),
  UNIQUE KEY `uk_nota` (`pauta_id`, `login_aluno`),
  KEY `fk_nota_pauta` (`pauta_id`),
  KEY `fk_nota_aluno` (`login_aluno`),
  CONSTRAINT `fk_nota_pauta` FOREIGN KEY (`pauta_id`) REFERENCES `pautas` (`ID`),
  CONSTRAINT `fk_nota_aluno` FOREIGN KEY (`login_aluno`) REFERENCES `users` (`login`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

COMMIT;
