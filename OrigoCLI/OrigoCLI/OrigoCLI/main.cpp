#include <vector>

#include "OperationWriter.h"
#include "xml/rapidxml.hpp"

struct WriterSettings
{
	WriterSettings() : inputFile(""), tsOutputFile(""), phpOutputFile("") {};

	std::string inputFile;
	std::string tsOutputFile;
	std::string phpOutputFile;
};

int main(int argc, char* argv[])
{
	std::ifstream settingsFile("..\\settings.xml", std::ios::binary);
	if (!settingsFile.is_open())
	{	
		std::cout << "Error: Could not open settings file." << std::endl;
		return 1;
	}

	std::vector<char> buffer((std::istreambuf_iterator<char>(settingsFile)), std::istreambuf_iterator<char>());
	buffer.push_back('\0');

	rapidxml::xml_document<> xml;
	try 
	{
		xml.parse<0>(&buffer[0]);
	}
	catch (const rapidxml::parse_error& e) 
	{
		std::cerr << "Parse error: " << e.what() << std::endl;
		return 1;
	}

	WriterSettings writerSettings;
	rapidxml::xml_node<>* root = xml.first_node();
	if (root) {
		rapidxml::xml_node<>* writerSettingsNode = root->first_node("operationWriter");
		if (writerSettingsNode)
		{
			rapidxml::xml_node<>* inputFileString = writerSettingsNode->first_node("input");
			if (inputFileString)
				writerSettings.inputFile = inputFileString->value();

			rapidxml::xml_node<>* tsOutputFileString = writerSettingsNode->first_node("tsOutput");
			if (tsOutputFileString)
				writerSettings.tsOutputFile = tsOutputFileString->value();

			rapidxml::xml_node<>* phpOutputFileString = writerSettingsNode->first_node("phpOutput");
			if (phpOutputFileString)
				writerSettings.phpOutputFile = phpOutputFileString->value();
		}
	}
	settingsFile.close();

	OperationWriter op(writerSettings.inputFile, writerSettings.tsOutputFile, writerSettings.phpOutputFile);
	if (argc > 1)
	{
		op.ReadFromCLI(argc, argv);
	}
	op.CopyOperations();

	std::cout << "Operation copying completed successfully." << std::endl;
	return 0;
}