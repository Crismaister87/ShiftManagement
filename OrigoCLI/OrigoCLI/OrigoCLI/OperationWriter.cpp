#include "OperationWriter.h"

void OperationWriter::DisplayHelp() const
{
	std::cout << "Help: Origo CLI is a command-line interface for Origo." << std::endl;
	std::cout << "Usage: OrigoCLI [options]" << std::endl;
	std::cout << "Options:" << std::endl;
	std::cout << " -h		Show this help message and exit" << std::endl;
	std::cout << " -i		Select input folder" << std::endl;
	std::cout << " -ot		Select typescript output folder" << std::endl;
	std::cout << " -op		Select php output folder" << std::endl;
}

void OperationWriter::DisplayIntialSettings() const
{
	std::cout << "Initial settings:" << std::endl;
	if (settingsComplete.test(0))
		std::cout << "Input path: " << inputPath << std::endl;
	if (settingsComplete.test(1))
		std::cout << "Typescript output folder: " << tsOutputPath << std::endl;
	if (settingsComplete.test(2))
		std::cout << "PHP output folder: " << phpOutputPath << std::endl;
	std::cout << std::endl;
}

bool OperationWriter::ValidatePath(const std::string& path) const
{
	const std::filesystem::path file{ path };
	return std::filesystem::exists(file) && std::filesystem::is_regular_file(file);
}

bool OperationWriter::ValidateLine(const std::string& line) const
{
	for (const char& c : line)
	{
		if (!std::isalnum(c) && c != '_')
			return false;
	}
	return true;
}

void OperationWriter::DisplayOpenFileError(const std::string& path) const
{
	throw std::runtime_error("Error! Could not open file: " + path);
}

void OperationWriter::ReadFromCLI(int argc, char* argv[])
{
	for (int i = 1; i < argc; ++i)
	{
		switch (cliState)
		{
		case CLIState::ReadingOption:
		{
			std::string option(argv[i]);
			if (option.compare("-h") == 0)
			{
				readingOption = ReadingOption::None;
				cliState = CLIState::ReadingOption;
			}
			else if (option.compare("-i") == 0)
			{
				readingOption = ReadingOption::InputPath;
				cliState = CLIState::ReadingPath;
			}
			else if (option.compare("-ot") == 0)
			{
				readingOption = ReadingOption::TSsOutputPath;
				cliState = CLIState::ReadingPath;
			}
			else if (option.compare("-op") == 0)
			{
				readingOption = ReadingOption::PHPOutputPath;
				cliState = CLIState::ReadingPath;
			}
			else
			{
				throw std::runtime_error("Error! Unknown option: " + option);
			}
			break;
		}

		case CLIState::ReadingPath:
		{
			if (ValidatePath(argv[i]))
			{
				switch (readingOption)
				{
				case ReadingOption::InputPath:
					settingsComplete.set(0);
					inputPath = argv[i];
					break;

				case ReadingOption::TSsOutputPath:
					settingsComplete.set(1);
					tsOutputPath = argv[i];
					break;

				case ReadingOption::PHPOutputPath:
					settingsComplete.set(2);
					phpOutputPath = argv[i];
					break;

				case ReadingOption::None:
					std::string path(argv[i]);
					throw std::runtime_error("Error! No option selected for path: " + path);
				}
				cliState = CLIState::ReadingOption;
				break;
			}
			else
			{
				std::string path(argv[i]);
				throw std::runtime_error("Error! Invalid path: " + path);
			}
		}
		}
	}
}

void OperationWriter::CopyOperations()
{
	if (settingsComplete.all())
	{
		std::ifstream inputFile(inputPath);
		if (!inputFile.is_open())
			DisplayOpenFileError(inputPath);

		std::stringstream inputBuffer;
		inputBuffer << inputFile.rdbuf();
		inputFile.close();

		std::stringstream tsBuffer;
		tsBuffer << "namespace Data {\n";

		std::stringstream phpBuffer;
		phpBuffer << "<?php\n";

		std::bitset<2> copyOptionDone;
		copyOptionDone.reset();
		CopyingOption cpOpt = CopyingOption::None;

		int settingIdxNo = 0;
		std::string line;
		while (std::getline(inputBuffer, line)) {
			switch (cpOpt)
			{
			case CopyingOption::None:
			{
				if (line.compare("[DB_ACCESS]") == 0)
				{
					cpOpt = CopyingOption::DB_ACCESS;
					tsBuffer << "export enum DBGetOperations {\n";
					phpBuffer << "enum AccessOperations : int {\n";
					copyOptionDone.set(0);
					settingIdxNo = 0;
				}
				else if (line.compare("[DB_UPDATE]") == 0)
				{
					cpOpt = CopyingOption::DB_UPDATE;
					tsBuffer << "export enum DBSetOperations {\n";
					phpBuffer << "enum UpdateOperations : int {\n";
					copyOptionDone.set(1);
					settingIdxNo = 0;
				}
				else if (line.size() > 0)
				{
					throw std::runtime_error("Error! Invalid line in input file: " + line);
				}
				break;
			}
			case CopyingOption::DB_ACCESS:
			{
				if (line.compare("[DB_UPDATE]") == 0)
				{
					if (copyOptionDone.test(1))
						throw std::runtime_error("Error! [DB_UPDATE] section already read!");

					tsBuffer << "\tNone\n}\n\n";
					phpBuffer << "}\n\n";

					cpOpt = CopyingOption::DB_UPDATE;
					tsBuffer << "export enum DBSetOperations {\n";
					phpBuffer << "enum UpdateOperations : int {\n";
					copyOptionDone.set(1);
					settingIdxNo = 0;
				}
				else if (line.size() > 0 && ValidateLine(line))
				{
					tsBuffer << "\t" << line << ",\n";
					phpBuffer << "\tcase " << line << " = " << settingIdxNo << ";\n";
					settingIdxNo++;
				}
				break;
			}
			case CopyingOption::DB_UPDATE:
			{
				if (line.compare("[DB_ACCESS]") == 0)
				{
					if (copyOptionDone.test(0))
						throw std::runtime_error("Error! [DB_ACCESS] section already read!");

					tsBuffer << "\tNone\n}\n\n";
					phpBuffer << "}\n\n";

					cpOpt = CopyingOption::DB_ACCESS;
					tsBuffer << "export enum DBGetOperations {\n";
					phpBuffer << "enum AccessOperations : int {\n";
					copyOptionDone.set(0);
					settingIdxNo = 0;
				}
				else if (line.size() > 0 && ValidateLine(line))
				{
					tsBuffer << "\t" << line << ",\n";
					phpBuffer << "\tcase " << line << " = " << settingIdxNo << ";\n";
					settingIdxNo++;
				}
				break;
			}
			}
		}

		if (copyOptionDone.all())
		{
			tsBuffer << "\tNone\n}\n}";
			phpBuffer << "}\n?>";
		}
		else
		{
			throw std::runtime_error("Error! Both [DB_ACCESS] and [DB_UPDATE] sections must be present in the input file!");
		}

		std::ofstream tsOutputFile(tsOutputPath, std::ios::binary | std::ios::trunc);
		if (!tsOutputFile.is_open())
			DisplayOpenFileError(tsOutputPath);

		std::ofstream phpOutputFile(phpOutputPath, std::ios::binary | std::ios::trunc);
		if (!phpOutputFile.is_open())
			DisplayOpenFileError(phpOutputPath);

		tsOutputFile << tsBuffer.rdbuf();
		tsOutputFile.close();

		phpOutputFile << phpBuffer.rdbuf();
		phpOutputFile.close();
	}
	else
	{
		std::string errorMsg = "Initialization Error: ";
		if (!settingsComplete.test(0)) errorMsg += "Input path not set. ";
		if (!settingsComplete.test(1)) errorMsg += "TypeScript output folder not set. ";
		if (!settingsComplete.test(2)) errorMsg += "PHP output folder not set. ";
		throw std::runtime_error(errorMsg);
	}
}