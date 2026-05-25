#pragma once
#include <iostream>
#include <bitset>
#include <filesystem>
#include <fstream>
#include <string>

class OperationWriter
{
private:
	enum class ReadingOption
	{
		InputPath = 0,
		TSsOutputPath = 1,
		PHPOutputPath = 2,
		None = 3
	};

	enum class CLIState
	{
		ReadingOption,
		ReadingPath
	};

	enum class CopyingOption
	{
		DB_ACCESS = 0,
		DB_UPDATE = 1,
		None = 2
	};

	std::string inputPath;
	std::string tsOutputPath;
	std::string phpOutputPath;

	std::bitset<3> settingsComplete;
	CLIState cliState;
	ReadingOption readingOption;

	void DisplayHelp() const;
	void DisplayIntialSettings() const;
	bool ValidatePath(const std::string& path) const;
	bool ValidateLine(const std::string& line) const;
	void DisplayOpenFileError(const std::string& path) const;

public:
	OperationWriter(std::string input = "", std::string tsOutput = "", std::string phpOutput = "")
		: inputPath(input), tsOutputPath(tsOutput), phpOutputPath(phpOutput),
		cliState(CLIState::ReadingOption), readingOption(ReadingOption::None)
	{
		settingsComplete.reset();
		settingsComplete.set(0, ValidatePath(inputPath));
		settingsComplete.set(1, ValidatePath(tsOutputPath));
		settingsComplete.set(2, ValidatePath(phpOutputPath));

		if (settingsComplete.any())
			DisplayIntialSettings();
	}

	void ReadFromCLI(int argc, char* argv[]);
	void CopyOperations();
};